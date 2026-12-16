<?php

namespace App\Services\Member;

use App\Models\Member\Member;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use GuzzleHttp\Cookie\CookieJar;

class MemberImportService
{
    public function importData(): int
    {
        $jar = new CookieJar();
        $html = $this->fetchViaPost($jar);
        $rows = $this->extract($html);
        $exits = $this->fetchExits($jar);

        return $this->importNewMembers($rows, $exits);
    }

    protected function fetch(string $url): string
    {
        return Http::get($url)->body();
    }

    protected function fetchViaPost(CookieJar $jar): string
    {

        $params=["Vereinsnummer" => config('members.external_system_club_id'),"Benutzername"=>config('members.external_system_user'),"Passwort"=> config('members.external_system_password')];
        $loginUrl=config('members.external_system_url',"https://212.58.87.29/Prog_Mitglieder/eingabe.php");
       

        // 1️⃣ POST: Login / Session starten
        $response = Http::withOptions([
                'allow_redirects' => true,  // folgt 302 Redirect
                'verify' => false,          // SSL IP/Hostname umgehen
                'cookies' => $jar,          // speichert PHPSESSID
            ])->withHeaders([
                'User-Agent' => 'PostmanRuntime/7.51.0',
                'Cache-Control' => 'no-cache',
             ])
            ->attach('Vereinsnummer', $params['Vereinsnummer'])
            ->attach('Benutzername', $params['Benutzername'])
            ->attach('Passwort', $params['Passwort'])
            ->post($loginUrl, $params);

        // Optional Debug: HTML nach POST + Redirect
        file_put_contents(storage_path('import_debug_post.html'), $response->body());
        
        // 2️⃣ GET: Mitgliederliste mit Session-Cookie
    

        if (!$response->successful()) {
            throw new \RuntimeException('Import-Quelle nicht erreichbar');
        }

        return $response->body();

    }

    protected function extract(string $html): array
    {
        preg_match('/var\s+_grid_Mitglied\s*=\s*(\[\{.*?\}\])<\/script>/s', $html, $matches);

        if (empty($matches[1])) {
            throw new \RuntimeException('_grid_Mitglied nicht gefunden');
        }
        

        return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    }

    protected function fetchExits(CookieJar $jar): array
    {
        $exits = [];
        $params = [];

        do {
            $response = Http::withOptions([
                'allow_redirects' => true,
                'verify' => false,
                'cookies' => $jar,
            ])->withHeaders([
                'User-Agent' => 'PostmanRuntime/7.51.0',
                'Cache-Control' => 'no-cache',
            ])->get('https://212.58.87.29/Prog_Mitglieder/Verein-Austritte.php', $params);

            if (! $response->successful()) {
                throw new \RuntimeException('Austrittsquelle nicht erreichbar');
            }

            $html = $response->body();
            if (preg_match('/var\s+_grid_Mitglied\s*=\s*(\[.*?\])\s*;?\s*<\/script>/s', $html, $matches)) {
                $yearExits = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($yearExits) || ! array_is_list($yearExits) || $yearExits === []) {
                    throw new \RuntimeException('Ungültige Austrittsdaten');
                }

                foreach ($yearExits as $row) {
                    if (! is_array($row) || ! isset($row['lID'], $row['codtAustrittsdatum'])
                        || (! is_string($row['lID']) && ! is_int($row['lID'])) || trim((string) $row['lID']) === ''
                        || ! is_string($row['codtAustrittsdatum'])
                        || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s|$)/', $row['codtAustrittsdatum'], $date)
                        || ! checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
                        throw new \RuntimeException('Ungültiger Austrittsdatensatz');
                    }

                    $id = (string) $row['lID'];
                    if (! isset($exits[$id]) || $row['codtAustrittsdatum'] > $exits[$id]['codtAustrittsdatum']) {
                        $exits[$id] = $row;
                    }
                }
            } elseif (str_contains($html, 'Keine Datensätze vorhanden!') && ! str_contains($html, '_grid_Mitglied')) {
                $yearExits = [];
            } else {
                throw new \RuntimeException('Unerwartete Antwort der Austrittsquelle');
            }

            $params = ['a' => -1];
        } while ($yearExits !== []);

        return array_values($exits);
    }

    protected function importNewMembers(array $rows, array $exits): int
    {
        $importIds = [];
        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row['lID']) || (! is_string($row['lID']) && ! is_int($row['lID']))
                || trim((string) $row['lID']) === '') {
                throw new \RuntimeException('Ungültiger Mitgliedsdatensatz');
            }
            $importIds[] = (string) $row['lID'];
        }

        // vorhandene IDs einmalig laden → performant
        $existingIds = Member::pluck('external_id')->toArray();

        $newRows = array_filter($rows, fn ($row) =>
            !in_array((string) $row['lID'], $existingIds, true)
        );
        // Zu löschende IDs
        $exitIds = array_column($exits, 'lID');
        $idsToDelete = array_diff($existingIds, $importIds, $exitIds);
        $count=0;

        DB::transaction(function () use ($newRows, $idsToDelete, $importIds, $exits, &$count) {
            Member::whereIn('external_id', $importIds)->whereNotNull('left_at')->update(['left_at' => null]);

            // ❌ Entfernen
            if (!empty($idsToDelete)) {
                Member::whereIn('external_id', $idsToDelete)->whereNull('left_at')->delete();
            }
            
            foreach ($newRows as $row) {
                $member = Member::create(
                    $this->transform($row)
                );
                
                // joined Status-Eintrag erstellen
                $member->statusHistory()->create([
                    'action' => 'joined',
                    'action_date' => $member->entry_date,
                ]);
                
                $count++;
            }

            foreach ($exits as $row) {
                $deceased = in_array($row['bVerstorben'] ?? null, [1, '1'], true);
                if (! $deceased && in_array((string) $row['lID'], $importIds, true)) {
                    continue;
                }

                $exitDate = $this->parseDate($row['codtAustrittsdatum']);
                $dates = ['left_at' => $exitDate];
                if ($deceased) {
                    $dates['deceased_at'] = $exitDate;
                }

                $member = Member::where('external_id', $row['lID'])->first();
                if ($member) {
                    $member->update($dates);
                } else {
                    $attributes = $this->transform($row);
                    $attributes['entry_date'] = null;
                    Member::create(array_merge($attributes, $dates));
                    $count++;
                }
            }
        });

        return $count;
    }

    protected function transform(array $row): array
    {
        [$lastName,$firstName] = $this->splitName($row['strxName']);

        return [
            'external_id'  => $row['lID'],
            'first_name'     => $firstName,
            'last_name'      => $lastName,
            'entry_date'     => $this->parseDate($row['codtEintrittsdatum'] ?? null),
            'city'           => $row['strxOrt'] ?? null,
            'zip_code'       => $row['strxPostleitzahl'] ?? null,
            'street'         => $row['strxStrasse'] ?? null,
            'gender'         => $this->mapGender($row['lGeschlecht'] ?? null),
            'birth_date'     => $this->parseDate($row['codtGeburtsdatum']), // falls später vorhanden
        ];
    }

    protected function splitName(string $name): array
    {
        $parts = explode(' ', trim($name), 2);

        return [
            $parts[0] ?? null,
            $parts[1] ?? null,
        ];
    }

    protected function mapGender(?string $value): ?string
    {
        return match ($value) {
            '1' => 'male',
            '2' => 'female',
            '3' => 'diverse',
            default => null,
        };
    }

    protected function parseDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        return substr($date, 0, 10); // YYYY-MM-DD
    }
}