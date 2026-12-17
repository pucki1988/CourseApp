<?php

namespace App\Services\Member;

use App\Exceptions\MemberFileImportException;
use App\Models\Member\Department;
use App\Models\Member\Member;
use App\Models\Member\MemberGroup;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class MemberFileImport
{
    public const MAX_ROWS = 5000;

    public const COLUMNS = [
        'Externe ID' => 'external_id',
        'Vorname' => 'first_name',
        'Nachname' => 'last_name',
        'Geburtsdatum' => 'birth_date',
        'Eintrittsdatum' => 'entry_date',
        'Straße' => 'street',
        'PLZ' => 'zip_code',
        'Ort' => 'city',
        'Geschlecht' => 'gender',
        'Gruppen' => 'groups',
        'Sparten' => 'departments',
    ];

    public function preview(string $path, string $extension, bool $lock = false): array
    {
        $options = new CsvOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = match ($extension) {
            'csv' => new CsvReader($options),
            'xlsx' => new XlsxReader,
            default => throw new MemberFileImportException('Bitte eine CSV- oder XLSX-Datei auswählen.'),
        };

        $records = [];
        $errors = [];
        $header = null;
        $sheetCount = 0;
        $reader->open($path);
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                if (++$sheetCount > 1) {
                    throw new MemberFileImportException('Die Excel-Datei darf nur ein Tabellenblatt enthalten.');
                }

                foreach ($sheet->getRowIterator() as $number => $row) {
                    $values = $row->toArray();
                    if ($header === null) {
                        $header = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $values);
                        if ($header !== array_keys(self::COLUMNS)) {
                            throw new MemberFileImportException('Die Spalten stimmen nicht mit der Vorlage überein.');
                        }

                        continue;
                    }

                    if (count(array_filter($values, fn ($value) => $value !== null && $value !== '')) === 0) {
                        continue;
                    }

                    if (count($records) + count($errors) >= self::MAX_ROWS) {
                        throw new MemberFileImportException('Die Datei darf höchstens 5.000 Datenzeilen enthalten.');
                    }

                    if (count($values) > count(self::COLUMNS)) {
                        $errors[] = "Zeile {$number}: Zu viele Spalten.";

                        continue;
                    }

                    $records[$number] = array_combine(array_values(self::COLUMNS), array_pad($values, count(self::COLUMNS), null));
                }
            }
        } finally {
            $reader->close();
        }

        if ($header === null || $records === []) {
            $errors[] = 'Die Datei enthält keine Mitgliedsdaten.';
        }

        $ids = [];
        foreach ($records as $row) {
            if (is_string($row['external_id']) || is_int($row['external_id'])) {
                $id = trim((string) $row['external_id']);
                if ($id !== '' && mb_check_encoding($id, 'UTF-8') && mb_strlen($id) <= 255) {
                    $ids[] = $id;
                }
            }
        }
        $query = Member::query()->whereIn('external_id', $ids);
        if ($lock) {
            $query->lockForUpdate();
        }
        /** @var Collection<int, Member> $members */
        $members = $query->with(['groups', 'departments'])->get()->keyBy('id');
        $idKeys = $this->externalIdKeys(array_merge($ids, $members->pluck('external_id')->all()));
        /** @var Collection<string, Member> $membersByIdKey */
        $membersByIdKey = $members->keyBy(fn (Member $member) => $idKeys[$member->external_id]);
        $groups = MemberGroup::query()->get()->keyBy('name');
        $departments = Department::query()->get()->keyBy('name');
        $seen = [];
        $changes = [];
        $counts = ['new' => 0, 'changed' => 0, 'unchanged' => 0];

        foreach ($records as $number => $row) {
            $rowErrors = [];
            foreach ($row as $key => $value) {
                if ($value instanceof DateTimeInterface && in_array($key, ['birth_date', 'entry_date'], true)) {
                    $row[$key] = $value->format('Y-m-d');
                } elseif ($value !== null && ! is_string($value) && ! is_int($value)) {
                    $label = array_search($key, self::COLUMNS, true);
                    $rowErrors[] = "Ungültiger Wert in {$label}.";
                } else {
                    $row[$key] = trim((string) $value);
                    if (! mb_check_encoding($row[$key], 'UTF-8')) {
                        $rowErrors[] = 'Die Datei enthält ungültige UTF-8-Zeichen.';
                    }
                }
            }
            if ($rowErrors !== []) {
                $errors[] = "Zeile {$number}: ".implode(' ', $rowErrors);

                continue;
            }
            $id = $row['external_id'];
            $idKey = $idKeys[$id] ?? null;
            if ($idKey !== null && isset($seen[$idKey])) {
                $rowErrors[] = 'Externe ID ist in der Datei mehrfach vorhanden.';
            }
            if ($idKey !== null) {
                $seen[$idKey] = true;
            }
            $member = $idKey === null ? null : $membersByIdKey->get($idKey);
            foreach (['birth_date', 'entry_date'] as $field) {
                if ($row[$field] !== '') {
                    $date = $this->parseDate($row[$field]);
                    if ($date === null) {
                        $label = array_search($field, self::COLUMNS, true);
                        $rowErrors[] = "Ungültiges Datum in {$label}.";
                    } else {
                        $row[$field] = $date;
                    }
                }
            }
            $row['gender'] = match (mb_strtolower($row['gender'])) {
                'männlich', 'male' => 'male',
                'weiblich', 'female' => 'female',
                'divers', 'diverse' => 'diverse',
                default => $row['gender'],
            };
            $required = $member ? 'nullable' : 'required';
            $validator = Validator::make($row, [
                'external_id' => ['required', 'string', 'max:255'],
                'first_name' => [$required, 'string', 'max:255'],
                'last_name' => [$required, 'string', 'max:255'],
                'birth_date' => [$required, 'date_format:Y-m-d'],
                'entry_date' => ['nullable', 'date_format:Y-m-d'],
                'street' => [$required, 'string', 'max:255'],
                'zip_code' => [$required, 'string', 'max:255'],
                'city' => [$required, 'string', 'max:255'],
                'gender' => [$required, Rule::in(['male', 'female', 'diverse'])],
            ], [
                'required' => ':attribute ist erforderlich.',
                'string' => ':attribute muss ein Text sein.',
                'max' => ':attribute darf höchstens :max Zeichen lang sein.',
                'date_format' => ':attribute muss ein gültiges Datum sein.',
                'in' => ':attribute muss weiblich, männlich oder divers sein.',
            ], array_flip(self::COLUMNS));
            foreach ($validator->errors()->all() as $message) {
                $rowErrors[] = $message;
            }
            $relations = [];
            foreach (['groups' => $groups, 'departments' => $departments] as $field => $catalog) {
                if ($row[$field] === '') {
                    continue;
                }
                $relationIds = [];
                foreach (explode('|', $row[$field]) as $name) {
                    $name = trim($name);
                    $item = $catalog->get($name);
                    if ($name === '' || ! $item) {
                        $label = $field === 'groups' ? 'Gruppe' : 'Sparte';
                        $rowErrors[] = "Unbekannte {$label}: {$name}.";

                        continue;
                    }
                    $relationIds[] = $item->getKey();
                }
                $relations[$field] = array_values(array_unique($relationIds));
                sort($relations[$field]);
                if ($member?->deceased_at) {
                    $existing = $member->{$field}->modelKeys();
                    if (array_diff($relations[$field], $existing)) {
                        $rowErrors[] = 'Verstorbenen Mitgliedern dürfen keine neuen Gruppen oder Sparten zugeordnet werden.';
                    }
                }
            }
            if ($rowErrors !== []) {
                $errors[] = "Zeile {$number}: ".implode(' ', $rowErrors);

                continue;
            }
            $attributes = array_filter(
                array_diff_key($row, array_flip(['groups', 'departments'])),
                fn ($value) => $value !== ''
            );
            if ($member) {
                unset($attributes['external_id']);
            }
            $changed = ! $member;
            if ($member) {
                foreach ($attributes as $field => $value) {
                    $current = $member->getAttribute($field);
                    $current = $current instanceof DateTimeInterface ? $current->format('Y-m-d') : $current;
                    if ((string) $current !== $value) {
                        $changed = true;
                    }
                }
                foreach ($relations as $field => $relationIds) {
                    $existing = $member->{$field}->modelKeys();
                    sort($existing);
                    if ($existing !== $relationIds) {
                        $changed = true;
                    }
                }
            }
            $counts[! $member ? 'new' : ($changed ? 'changed' : 'unchanged')]++;
            $changes[] = ['id' => $id, 'attributes' => $attributes, 'relations' => $relations];
        }

        $state = $members->sortKeys()->map(fn (Member $member) => [
            'attributes' => $member->getRawOriginal(),
            'groups' => $member->groups->modelKeys(),
            'departments' => $member->departments->modelKeys(),
        ])->all();

        return [
            'errors' => $errors,
            'counts' => $counts,
            'changes' => $changes,
            'fingerprint' => hash('sha256', serialize([$records, $state, $changes, $counts, $errors])),
        ];
    }

    public function confirm(string $path, string $extension, string $fingerprint): array
    {
        return DB::transaction(function () use ($path, $extension, $fingerprint): array {
            $preview = $this->preview($path, $extension, true);
            if ($preview['errors'] !== [] || ! hash_equals($fingerprint, $preview['fingerprint'])) {
                throw new MemberFileImportException('Die Datei oder der Datenbestand hat sich geändert. Bitte erneut prüfen.');
            }
            foreach ($preview['changes'] as $change) {
                $member = Member::query()->where('external_id', $change['id'])->first();
                if ($member) {
                    $member->fill($change['attributes'])->save();
                } else {
                    $member = Member::create($change['attributes']);
                    if ($member->entry_date) {
                        $member->statusHistory()->create(['action' => 'joined', 'action_date' => $member->entry_date]);
                    }
                }
                foreach ($change['relations'] as $relation => $ids) {
                    $member->{$relation}()->sync($ids);
                }
            }

            return $preview['counts'];
        });
    }

    protected function externalIdKeys(array $ids): array
    {
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }

        $connection = (new Member)->getConnection();
        if ($connection->getDriverName() === 'sqlite') {
            return array_combine($ids, $ids);
        }

        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new MemberFileImportException('Der Mitgliederimport unterstützt diese Datenbank nicht.');
        }

        $column = $connection->selectOne(
            'SELECT COLLATION_NAME AS collation_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            [$connection->getTablePrefix().(new Member)->getTable(), 'external_id'],
        );
        if (! $column || $column->collation_name !== 'utf8mb4_unicode_ci') {
            throw new MemberFileImportException('Die Kollation der externen Mitglieds-ID entspricht nicht dem dokumentierten Datenbankschema.');
        }

        $keys = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $expressions = [];
            foreach ($chunk as $index => $id) {
                $expressions[] = "HEX(WEIGHT_STRING(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci AS CHAR(255))) AS id_{$index}";
            }
            $result = (array) $connection->selectOne('SELECT '.implode(', ', $expressions), $chunk);
            foreach ($chunk as $index => $id) {
                $keys[$id] = $result["id_{$index}"];
            }
        }

        return $keys;
    }

    private function parseDate(string $value): ?string
    {
        foreach (['!Y-m-d', '!d.m.Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            if ($date && $date->format(substr($format, 1)) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }
}
