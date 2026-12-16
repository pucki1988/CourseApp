<?php

use App\Models\Member\Member;
use App\Services\Member\MemberImportService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function importRow(string $id, array $attributes = []): array
{
    return array_merge([
        'lID' => $id,
        'strxName' => 'Beispiel Anna',
        'codtEintrittsdatum' => '2020-01-01 00:00:00',
        'codtAustrittsdatum' => '2026-05-18 00:00:00',
        'codtGeburtsdatum' => '1990-01-01 00:00:00',
        'strxOrt' => 'Berlin',
        'strxPostleitzahl' => '10115',
        'strxStrasse' => 'Testweg 1',
        'lGeschlecht' => '2',
    ], $attributes);
}

function importMember(string $id, array $attributes = []): Member
{
    return Member::create(array_merge([
        'external_id' => $id,
        'first_name' => 'Anna',
        'last_name' => 'Beispiel',
        'entry_date' => '2020-01-01',
        'birth_date' => '1990-01-01',
        'city' => 'Berlin',
        'zip_code' => '10115',
        'street' => 'Testweg 1',
        'gender' => 'female',
    ], $attributes));
}

function importHtml(array $rows): string
{
    return '<script>var _grid_Mitglied='.json_encode($rows, JSON_THROW_ON_ERROR).'</script>';
}

beforeEach(function () {
    $this->originalStoragePath = $this->app->storagePath();
    $this->importStoragePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'courseapp-import-'.bin2hex(random_bytes(8));
    mkdir($this->importStoragePath);
    $this->app->useStoragePath($this->importStoragePath);
    config([
        'members.external_system_url' => 'https://example.test/eingabe.php',
        'members.external_system_club_id' => 'test',
        'members.external_system_user' => 'test',
        'members.external_system_password' => 'test',
    ]);
});

afterEach(function () {
    $this->app->useStoragePath($this->originalStoragePath);
    $debugFile = $this->importStoragePath.DIRECTORY_SEPARATOR.'import_debug_post.html';
    if (is_file($debugFile)) {
        unlink($debugFile);
    }
    rmdir($this->importStoragePath);
});

it('imports exits across relative years without losing active or previously exited members', function () {
    $active = importMember('1', ['left_at' => '2022-01-01']);
    $exiting = importMember('2');
    $preserved = importMember('5', ['left_at' => '2018-01-01']);
    importMember('6');

    $requests = [];
    Http::fake(function (Request $request, array $options) use (&$requests) {
        $requests[] = [$request->url(), $options['cookies']];
        $position = (count($requests) - 1) % 4;

        return match ($position) {
            0 => Http::response(importHtml([importRow('1'), importRow('7')])),
            1 => Http::response(importHtml([importRow('1'), importRow('2'), importRow('3')])),
            2 => Http::response(importHtml([
                importRow('3', ['codtAustrittsdatum' => '2025-01-01 00:00:00']),
                importRow('4', ['codtAustrittsdatum' => '2025-06-01 00:00:00']),
            ])),
            3 => Http::response("<strong><b style='font-size:20pt'>Keine Datensätze vorhanden!</b></strong>"),
        };
    });

    $service = app(MemberImportService::class);
    expect($service->importData())->toBe(3);
    expect($service->importData())->toBe(0);

    expect($active->fresh()->left_at)->toBeNull()
        ->and($exiting->fresh()->left_at->toDateString())->toBe('2026-05-18')
        ->and($preserved->fresh()->left_at->toDateString())->toBe('2018-01-01')
        ->and(Member::where('external_id', '6')->exists())->toBeFalse()
        ->and(Member::where('external_id', '3')->firstOrFail()->entry_date)->toBeNull()
        ->and(Member::where('external_id', '3')->firstOrFail()->left_at->toDateString())->toBe('2026-05-18')
        ->and(Member::where('external_id', '4')->firstOrFail()->left_at->toDateString())->toBe('2025-06-01')
        ->and(Member::where('external_id', '3')->firstOrFail()->statusHistory()->count())->toBe(0)
        ->and($exiting->fresh()->statusHistory()->count())->toBe(0)
        ->and($active->fresh()->statusHistory()->count())->toBe(0)
        ->and(Member::where('external_id', '7')->firstOrFail()->statusHistory()->count())->toBe(1)
        ->and(Member::count())->toBe(6);

    foreach ([0, 4] as $start) {
        expect($requests[$start][1])->toBe($requests[$start + 1][1])
            ->and($requests[$start + 1][1])->toBe($requests[$start + 2][1])
            ->and($requests[$start + 2][1])->toBe($requests[$start + 3][1])
            ->and(parse_url($requests[$start + 1][0], PHP_URL_QUERY))->toBeNull()
            ->and(parse_url($requests[$start + 2][0], PHP_URL_QUERY))->toBe('a=-1')
            ->and(parse_url($requests[$start + 3][0], PHP_URL_QUERY))->toBe('a=-1');
    }
});

it('imports the newest death flag even for active members without clearing existing death dates', function () {
    $active = importMember('1');
    $existing = importMember('2');
    $notDeceased = importMember('4', ['deceased_at' => '2020-05-01', 'left_at' => '2020-05-01']);
    $unknown = importMember('5', ['deceased_at' => '2020-05-02', 'left_at' => '2020-05-02']);
    $reactivated = importMember('6');
    $requests = 0;

    Http::fake(function () use (&$requests) {
        return match ($requests++ % 4) {
            0 => Http::response(importHtml([importRow('1'), importRow('6'), importRow('7')])),
            1 => Http::response(importHtml([
                importRow('1', ['bVerstorben' => '1']),
                importRow('2', ['bVerstorben' => 1]),
                importRow('3', ['bVerstorben' => '1']),
                importRow('4', ['bVerstorben' => '0']),
                importRow('5'),
                importRow('6', ['bVerstorben' => '0']),
                importRow('7', ['bVerstorben' => '1']),
            ])),
            2 => Http::response(importHtml([
                importRow('6', ['bVerstorben' => '1', 'codtAustrittsdatum' => '2025-01-01 00:00:00']),
            ])),
            3 => Http::response('Keine Datensätze vorhanden!'),
        };
    });

    $service = app(MemberImportService::class);
    expect($service->importData())->toBe(2)
        ->and($service->importData())->toBe(0);

    foreach ([$active->fresh(), $existing->fresh(), Member::where('external_id', '3')->firstOrFail(),
        Member::where('external_id', '7')->firstOrFail()] as $member) {
        expect($member->left_at->toDateString())->toBe('2026-05-18')
            ->and($member->deceased_at->toDateString())->toBe('2026-05-18');
    }

    expect(Member::where('external_id', '3')->firstOrFail()->entry_date)->toBeNull()
        ->and($active->fresh()->statusHistory()->count())->toBe(0)
        ->and($existing->fresh()->statusHistory()->count())->toBe(0)
        ->and(Member::where('external_id', '3')->firstOrFail()->statusHistory()->count())->toBe(0)
        ->and(Member::where('external_id', '7')->firstOrFail()->statusHistory()->count())->toBe(1)
        ->and($notDeceased->fresh()->deceased_at->toDateString())->toBe('2020-05-01')
        ->and($notDeceased->fresh()->left_at->toDateString())->toBe('2026-05-18')
        ->and($unknown->fresh()->deceased_at->toDateString())->toBe('2020-05-02')
        ->and($unknown->fresh()->left_at->toDateString())->toBe('2026-05-18')
        ->and($reactivated->fresh()->left_at)->toBeNull()
        ->and($reactivated->fresh()->deceased_at)->toBeNull();
});

it('does not modify members when the exit response is invalid or unavailable', function ($body, $status, $exception) {
    $member = importMember('2');
    Http::fake(function (Request $request) use ($body, $status) {
        return $request->method() === 'POST'
            ? Http::response(importHtml([importRow('1')]))
            : Http::response($body, $status);
    });

    expect(fn () => app(MemberImportService::class)->importData())->toThrow($exception);
    expect(Member::count())->toBe(1)
        ->and($member->fresh()->left_at)->toBeNull()
        ->and(Member::where('external_id', '1')->exists())->toBeFalse();
})->with([
    'server error' => ['', 500, RuntimeException::class],
    'login page' => ['<html>Bitte anmelden</html>', 200, RuntimeException::class],
    'invalid json' => ['<script>var _grid_Mitglied=[{invalid}]</script>', 200, JsonException::class],
    'invalid date' => [importHtml([importRow('2', ['codtAustrittsdatum' => '2026-02-31 00:00:00'])]), 200, RuntimeException::class],
]);

it('does not apply earlier years if a later request fails', function () {
    $member = importMember('2');
    $requests = 0;
    Http::fake(function () use (&$requests) {
        return match (++$requests) {
            1 => Http::response(importHtml([importRow('1')])),
            2 => Http::response(importHtml([importRow('2')])),
            default => Http::response('', 500),
        };
    });

    expect(fn () => app(MemberImportService::class)->importData())->toThrow(RuntimeException::class);
    expect($member->fresh()->left_at)->toBeNull()
        ->and(Member::where('external_id', '1')->exists())->toBeFalse();
});

it('rolls back the entire import when an exited member cannot be created', function () {
    $member = importMember('2');
    $requests = 0;
    Http::fake(function () use (&$requests) {
        return match (++$requests) {
            1 => Http::response(importHtml([importRow('1')])),
            2 => Http::response(importHtml([importRow('3', ['strxOrt' => null])])),
            default => Http::response('Keine Datensätze vorhanden!'),
        };
    });

    expect(fn () => app(MemberImportService::class)->importData())->toThrow(QueryException::class);
    expect($member->fresh())->not->toBeNull()
        ->and(Member::count())->toBe(1)
        ->and(Member::where('external_id', '1')->exists())->toBeFalse();
});
