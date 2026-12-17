<?php

use App\Filament\Pages\MemberFileImportPage;
use App\Models\Member\Department;
use App\Models\Member\Member;
use App\Models\Member\MemberGroup;
use App\Models\User;
use App\Services\Member\MemberFileImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Permission\Models\Permission;

class CaseInsensitiveMemberFileImport extends MemberFileImport
{
    protected function externalIdKeys(array $ids): array
    {
        $keys = [];
        foreach ($ids as $id) {
            $keys[$id] = strtolower($id);
        }

        return $keys;
    }
}

class MemberFileImportKeyProbe extends MemberFileImport
{
    public function keys(array $ids): array
    {
        return $this->externalIdKeys($ids);
    }
}

function fileImportUser(array $permissions = ['members.manage', 'members.view', 'members.create', 'members.update']): User
{
    foreach (['members.manage', 'members.view', 'members.create', 'members.update'] as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $user = User::factory()->create();
    $user->givePermissionTo($permissions);

    return $user;
}

function fileImportCsv(array $rows): UploadedFile
{
    $stream = fopen('php://temp', 'w+');
    fputcsv($stream, array_keys(MemberFileImport::COLUMNS), ';', '"', '');
    foreach ($rows as $row) {
        fputcsv($stream, $row, ';', '"', '');
    }
    rewind($stream);
    $content = stream_get_contents($stream);
    fclose($stream);

    return UploadedFile::fake()->createWithContent('mitglieder.csv', $content);
}

function fileImportRow(string $id, array $overrides = []): array
{
    return array_replace([
        0 => $id,
        1 => 'Anna',
        2 => 'Beispiel',
        3 => '02.01.1990',
        4 => '2020-01-01',
        5 => 'Teststraße 1',
        6 => '01234',
        7 => 'Berlin',
        8 => 'weiblich',
        9 => '',
        10 => '',
    ], $overrides);
}

it('provides a template only to users with create and update permissions', function () {
    $this->actingAs(fileImportUser());
    $stream = fopen('php://temp', 'w+');
    fwrite($stream, "\xEF\xBB\xBF");
    fputcsv($stream, array_keys(MemberFileImport::COLUMNS), ';', '"', '');
    rewind($stream);
    $content = stream_get_contents($stream);
    fclose($stream);
    Livewire::test(MemberFileImportPage::class)
        ->call('downloadTemplate')
        ->assertFileDownloaded('mitglieder-vorlage.csv', $content);

    $this->actingAs(fileImportUser(['members.manage', 'members.view', 'members.update']))
        ->get(MemberFileImportPage::getUrl())
        ->assertForbidden();
});

it('blocks file imports when the configured upload disk is public', function () {
    $this->actingAs(fileImportUser());
    config()->set('livewire.temporary_file_upload.disk', 'public');
    $this->get(MemberFileImportPage::getUrl())
        ->assertOk()
        ->assertSee('privaten lokalen Dateispeicher');
    Livewire::test(MemberFileImportPage::class)
        ->assertDontSee('Datei prüfen')
        ->call('previewFile')
        ->assertStatus(503);
});

it('removes the temporary file when the import is cancelled', function () {
    $this->actingAs(fileImportUser());
    $component = Livewire::test(MemberFileImportPage::class)
        ->set('file', fileImportCsv([fileImportRow('A')]));
    $path = $component->get('file')->getRealPath();
    expect(is_file($path))->toBeTrue();
    $component->call('cancelImport')->assertSet('file', null);
    expect(is_file($path))->toBeFalse();
});

it('previews without changes and imports new and changed members with their relations', function () {
    $this->actingAs(fileImportUser());
    $oldGroup = MemberGroup::create(['name' => 'Alt']);
    $group = MemberGroup::create(['name' => 'Kinder']);
    $department = Department::create(['name' => 'Turnen']);
    $member = Member::create([
        'external_id' => 'A', 'first_name' => 'Alt', 'last_name' => 'Name',
        'birth_date' => '1990-01-02', 'entry_date' => '2020-01-01',
        'street' => 'Alte Straße', 'zip_code' => '01234', 'city' => 'Berlin', 'gender' => 'female',
    ]);
    $member->groups()->attach($oldGroup);

    $component = Livewire::test(MemberFileImportPage::class)
        ->set('file', fileImportCsv([
            fileImportRow('A', [1 => 'Neu', 5 => '', 9 => 'Kinder', 10 => 'Turnen']),
            fileImportRow('B'),
        ]))
        ->call('previewFile')
        ->assertSet('previewCounts.new', 1)
        ->assertSet('previewCounts.changed', 1)
        ->assertSet('importErrors', []);
    expect(Member::count())->toBe(1);
    expect($member->fresh()->first_name)->toBe('Alt');

    $component->call('confirmImport')->assertHasNoErrors();
    expect(Member::count())->toBe(2);
    expect($member->fresh()->first_name)->toBe('Neu');
    expect($member->fresh()->street)->toBe('Alte Straße');
    expect($member->groups()->pluck('member_groups.id')->all())->toBe([$group->id]);
    expect($member->departments()->pluck('departments.id')->all())->toBe([$department->id]);
    expect(Member::where('external_id', 'B')->firstOrFail()->statusHistory()->count())->toBe(1);
});

it('reports invalid rows and prevents confirmation', function () {
    $this->actingAs(fileImportUser());
    Livewire::test(MemberFileImportPage::class)
        ->set('file', fileImportCsv([
            fileImportRow('A', [3 => '31.02.2020', 9 => 'Unbekannt']),
            fileImportRow('A'),
        ]))
        ->call('previewFile')
        ->assertSee('Zeile 2:')
        ->assertSee('Zeile 3:')
        ->assertSet('fingerprint', null);
    expect(Member::count())->toBe(0);
});

it('matches database-equivalent IDs and rejects duplicates before import', function () {
    DB::statement('CREATE TEMPORARY TABLE members (
        id INTEGER PRIMARY KEY AUTOINCREMENT, external_id TEXT COLLATE NOCASE NOT NULL UNIQUE,
        first_name TEXT NOT NULL, last_name TEXT NOT NULL, birth_date TEXT NOT NULL,
        entry_date TEXT, street TEXT NOT NULL, zip_code TEXT NOT NULL, city TEXT NOT NULL,
        gender TEXT NOT NULL, user_id INTEGER, managed_by_user_id INTEGER, account_id INTEGER,
        left_at TEXT, deceased_at TEXT, created_at TEXT, updated_at TEXT
    )');
    try {
        $member = Member::create([
            'external_id' => 'ABC', 'first_name' => 'Anna', 'last_name' => 'Beispiel',
            'birth_date' => '1990-01-02', 'entry_date' => '2020-01-01',
            'street' => 'Teststraße 1', 'zip_code' => '01234', 'city' => 'Berlin', 'gender' => 'female',
        ]);
        $import = new CaseInsensitiveMemberFileImport;
        $unchangedFile = fileImportCsv([fileImportRow('abc')]);
        $unchanged = $import->preview($unchangedFile->getRealPath(), 'csv');
        expect($unchanged['counts'])->toBe(['new' => 0, 'changed' => 0, 'unchanged' => 1]);
        $file = fileImportCsv([fileImportRow('abc', [1 => 'Neu'])]);
        $preview = $import->preview($file->getRealPath(), 'csv');
        expect($preview['counts'])->toBe(['new' => 0, 'changed' => 1, 'unchanged' => 0]);
        expect($preview['errors'])->toBe([]);
        $import->confirm($file->getRealPath(), 'csv', $preview['fingerprint']);
        expect($member->fresh()->first_name)->toBe('Neu');
        expect($member->fresh()->external_id)->toBe('ABC');

        $file = fileImportCsv([fileImportRow('NEW'), fileImportRow('new')]);
        $preview = $import->preview($file->getRealPath(), 'csv');
        expect($preview['errors'])->toHaveCount(1);
        expect($preview['errors'][0])->toContain('Zeile 3:', 'mehrfach');

        $file = fileImportCsv([fileImportRow('ABC'), fileImportRow('abc')]);
        $preview = $import->preview($file->getRealPath(), 'csv');
        expect($preview['errors'])->toHaveCount(1);
        expect(Member::count())->toBe(1);
    } finally {
        DB::statement('DROP TABLE temp.members');
    }
});

it('uses MySQL collation weights for case, accents and batches', function () {
    if (getenv('MEMBER_IMPORT_MYSQL_TESTS') !== '1') {
        $this->markTestSkipped('MySQL comparison test is opt-in and uses read-only queries.');
    }

    $mysqlDatabase = getenv('MEMBER_IMPORT_MYSQL_DATABASE');
    if (! $mysqlDatabase || $mysqlDatabase === ':memory:') {
        $this->markTestSkipped('Set MEMBER_IMPORT_MYSQL_DATABASE for the read-only MySQL test.');
    }

    $previous = DB::getDefaultConnection();
    $previousDatabase = config('database.connections.mysql.database');
    config()->set('database.connections.mysql.database', $mysqlDatabase);
    DB::purge('mysql');
    DB::setDefaultConnection('mysql');
    try {
        $ids = ['ABC', 'abc', 'cafe', 'café', '001', '1'];
        for ($number = 0; $number < MemberFileImport::MAX_ROWS; $number++) {
            $ids[] = 'TEST-'.$number;
        }
        $keys = (new MemberFileImportKeyProbe)->keys($ids);
        expect($keys['ABC'])->toBe($keys['abc']);
        expect($keys['cafe'])->toBe($keys['café']);
        expect($keys['001'])->not->toBe($keys['1']);
        expect($keys)->toHaveCount(count($ids));
    } finally {
        DB::setDefaultConnection($previous);
        DB::purge('mysql');
        config()->set('database.connections.mysql.database', $previousDatabase);
    }
});

it('previews and confirms database-equivalent IDs in temporary MySQL tables', function () {
    if (getenv('MEMBER_IMPORT_MYSQL_TEMP_TESTS') !== '1') {
        $this->markTestSkipped('MySQL integration test requires explicit permission for temporary tables.');
    }

    $mysqlDatabase = getenv('MEMBER_IMPORT_MYSQL_DATABASE');
    if (! $mysqlDatabase || $mysqlDatabase === ':memory:') {
        $this->markTestSkipped('Set MEMBER_IMPORT_MYSQL_DATABASE for the temporary-table test.');
    }

    $previous = DB::getDefaultConnection();
    $previousDatabase = config('database.connections.mysql.database');
    config()->set('database.connections.mysql.database', $mysqlDatabase);
    DB::purge('mysql');
    DB::setDefaultConnection('mysql');
    try {
        $connection = DB::connection('mysql');
        $prefix = $connection->getTablePrefix();
        if (! preg_match('/^[A-Za-z0-9_]*$/D', $prefix)) {
            throw new RuntimeException('Invalid table prefix for temporary-table test.');
        }
        $tables = [
            'members' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, external_id VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL UNIQUE, first_name VARCHAR(255) NOT NULL, last_name VARCHAR(255) NOT NULL, birth_date DATE NOT NULL, entry_date DATE NULL, street VARCHAR(255) NOT NULL, zip_code VARCHAR(255) NOT NULL, city VARCHAR(255) NOT NULL, gender VARCHAR(20) NOT NULL, user_id BIGINT UNSIGNED NULL, managed_by_user_id BIGINT UNSIGNED NULL, account_id BIGINT UNSIGNED NULL, left_at DATE NULL, deceased_at DATE NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL',
            'member_groups' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL',
            'departments' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, blsv_id VARCHAR(255) NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL',
            'member_group_member' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, member_id BIGINT UNSIGNED NOT NULL, member_group_id BIGINT UNSIGNED NOT NULL',
            'department_member' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, member_id BIGINT UNSIGNED NOT NULL, department_id BIGINT UNSIGNED NOT NULL',
            'member_status_history' => 'id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, member_id BIGINT UNSIGNED NOT NULL, action VARCHAR(20) NOT NULL, action_date DATE NOT NULL, note TEXT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL',
        ];
        foreach ($tables as $table => $columns) {
            $name = $prefix.$table;
            $connection->statement("CREATE TEMPORARY TABLE `{$name}` ({$columns})");
            $definition = array_values((array) $connection->selectOne("SHOW CREATE TABLE `{$name}`"));
            if (! str_contains(strtoupper($definition[1]), 'CREATE TEMPORARY TABLE')) {
                throw new RuntimeException('Temporary table isolation could not be verified.');
            }
        }

        $member = Member::create([
            'external_id' => 'ABC', 'first_name' => 'Anna', 'last_name' => 'Beispiel',
            'birth_date' => '1990-01-02', 'entry_date' => '2020-01-01',
            'street' => 'Teststraße 1', 'zip_code' => '01234', 'city' => 'Berlin', 'gender' => 'female',
        ]);
        $group = MemberGroup::create(['name' => 'Turnen']);
        $import = new MemberFileImport;
        $file = fileImportCsv([fileImportRow('abc', [1 => 'Neu', 9 => 'Turnen'])]);
        $preview = $import->preview($file->getRealPath(), 'csv');
        expect($preview['counts'])->toBe(['new' => 0, 'changed' => 1, 'unchanged' => 0]);
        expect($preview['errors'])->toBe([]);
        $import->confirm($file->getRealPath(), 'csv', $preview['fingerprint']);
        expect($member->fresh()->first_name)->toBe('Neu');
        expect($member->fresh()->external_id)->toBe('ABC');
        expect($member->groups()->pluck('member_groups.id')->all())->toBe([$group->id]);

        $accented = Member::create([
            'external_id' => 'café', 'first_name' => 'Anna', 'last_name' => 'Beispiel',
            'birth_date' => '1990-01-02', 'entry_date' => '2020-01-01',
            'street' => 'Teststraße 1', 'zip_code' => '01234', 'city' => 'Berlin', 'gender' => 'female',
        ]);
        $file = fileImportCsv([fileImportRow('CAFE', [1 => 'Neu'])]);
        $preview = $import->preview($file->getRealPath(), 'csv');
        expect($preview['counts'])->toBe(['new' => 0, 'changed' => 1, 'unchanged' => 0]);
        $import->confirm($file->getRealPath(), 'csv', $preview['fingerprint']);
        expect($accented->fresh()->first_name)->toBe('Neu');
        expect($accented->fresh()->external_id)->toBe('café');

        $file = fileImportCsv([fileImportRow('nouveau'), fileImportRow('nóuveau')]);
        $preview = $import->preview($file->getRealPath(), 'csv');
        expect($preview['errors'])->toHaveCount(1);
        expect($preview['errors'][0])->toContain('Zeile 3:', 'mehrfach');
        expect(Member::count())->toBe(2);
    } finally {
        DB::setDefaultConnection($previous);
        DB::purge('mysql');
        config()->set('database.connections.mysql.database', $previousDatabase);
    }
});

it('rejects confirmation if an affected member changed after preview', function () {
    $this->actingAs(fileImportUser());
    $member = Member::create([
        'external_id' => 'A', 'first_name' => 'Anna', 'last_name' => 'Beispiel',
        'birth_date' => '1990-01-02', 'entry_date' => '2020-01-01',
        'street' => 'Teststraße 1', 'zip_code' => '01234', 'city' => 'Berlin', 'gender' => 'female',
    ]);
    $component = Livewire::test(MemberFileImportPage::class)
        ->set('file', fileImportCsv([fileImportRow('A', [1 => 'Neu'])]))
        ->call('previewFile');
    $member->update(['city' => 'München']);
    $component->call('confirmImport')->assertSee('erneut prüfen');
    expect($member->fresh()->first_name)->toBe('Anna');
});

it('rejects confirmation if a group name is reassigned after preview', function () {
    $this->actingAs(fileImportUser());
    $first = MemberGroup::create(['name' => 'Erste']);
    $second = MemberGroup::create(['name' => 'Zweite']);
    $component = Livewire::test(MemberFileImportPage::class)
        ->set('file', fileImportCsv([fileImportRow('A', [9 => 'Erste'])]))
        ->call('previewFile');
    $first->update(['name' => 'Zwischenname']);
    $second->update(['name' => 'Erste']);
    $component->call('confirmImport')->assertSee('erneut prüfen');
    expect(Member::count())->toBe(0);
});

it('imports xlsx files and does not invent an entry history', function () {
    $this->actingAs(fileImportUser());
    $path = tempnam(sys_get_temp_dir(), 'member-xlsx-');
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(array_keys(MemberFileImport::COLUMNS)));
    $writer->addRow(Row::fromValues(fileImportRow('XLSX', [4 => ''])));
    $writer->close();
    try {
        $file = UploadedFile::fake()->createWithContent('mitglieder.xlsx', file_get_contents($path));
        Livewire::test(MemberFileImportPage::class)
            ->set('file', $file)
            ->call('previewFile')
            ->assertSet('previewCounts.new', 1)
            ->call('confirmImport')
            ->assertHasNoErrors();
        expect(Member::where('external_id', 'XLSX')->firstOrFail()->statusHistory()->count())->toBe(0);
    } finally {
        unlink($path);
    }
});

it('counts unchanged members without replacing blank relations', function () {
    $this->actingAs(fileImportUser());
    $group = MemberGroup::create(['name' => 'Bestehend']);
    $member = Member::create([
        'external_id' => 'A', 'first_name' => 'Anna', 'last_name' => 'Beispiel',
        'birth_date' => '1990-01-02', 'entry_date' => '2020-01-01',
        'street' => 'Teststraße 1', 'zip_code' => '01234', 'city' => 'Berlin', 'gender' => 'female',
    ]);
    $member->groups()->attach($group);
    Livewire::test(MemberFileImportPage::class)
        ->set('file', fileImportCsv([fileImportRow('A')]))
        ->call('previewFile')
        ->assertSet('previewCounts.unchanged', 1)
        ->call('confirmImport');
    expect($member->groups()->count())->toBe(1);
});

it('rolls back earlier rows when a later row fails during confirmation', function () {
    $this->actingAs(fileImportUser());
    $file = fileImportCsv([fileImportRow('A'), fileImportRow('B')]);
    $import = app(MemberFileImport::class);
    $preview = $import->preview($file->getRealPath(), 'csv');
    Event::listen('eloquent.creating: '.Member::class, function (Member $member): void {
        if ($member->external_id === 'B') {
            throw new RuntimeException('Test failure');
        }
    });

    expect(fn () => $import->confirm($file->getRealPath(), 'csv', $preview['fingerprint']))
        ->toThrow(RuntimeException::class, 'Test failure');
    expect(Member::count())->toBe(0);
});

it('rejects xlsx files with multiple sheets', function () {
    $this->actingAs(fileImportUser());
    $path = tempnam(sys_get_temp_dir(), 'member-xlsx-');
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(array_keys(MemberFileImport::COLUMNS)));
    $writer->addRow(Row::fromValues(fileImportRow('A')));
    $writer->addNewSheetAndMakeItCurrent();
    $writer->addRow(Row::fromValues(['Weitere Daten']));
    $writer->close();
    try {
        Livewire::test(MemberFileImportPage::class)
            ->set('file', UploadedFile::fake()->createWithContent('mitglieder.xlsx', file_get_contents($path)))
            ->call('previewFile')
            ->assertSee('nur ein Tabellenblatt')
            ->assertSet('fingerprint', null);
        expect(Member::count())->toBe(0);
    } finally {
        unlink($path);
    }
});

it('rejects files exceeding the agreed row limit without importing anything', function () {
    $this->actingAs(fileImportUser());
    $rows = array_fill(0, MemberFileImport::MAX_ROWS + 1, fileImportRow('A'));
    Livewire::test(MemberFileImportPage::class)
        ->set('file', fileImportCsv($rows))
        ->call('previewFile')
        ->assertSee('höchstens 5.000')
        ->assertSet('fingerprint', null);
    expect(Member::count())->toBe(0);
});

it('allows exactly the agreed maximum number of rows', function () {
    $this->actingAs(fileImportUser());
    $rows = array_map(fn (int $number) => fileImportRow((string) $number), range(1, MemberFileImport::MAX_ROWS));
    Livewire::test(MemberFileImportPage::class)
        ->set('file', fileImportCsv($rows))
        ->call('previewFile')
        ->assertSet('previewCounts.new', MemberFileImport::MAX_ROWS)
        ->assertSet('importErrors', []);
    expect(Member::count())->toBe(0);
});
