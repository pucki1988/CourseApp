<?php

namespace App\Filament\Pages;

use App\Exceptions\MemberFileImportException;
use App\Services\Member\MemberFileImport;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\WithFileUploads;
use OpenSpout\Common\Exception\OpenSpoutException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberFileImportPage extends Page
{
    use WithFileUploads {
        _startUpload as private startFileUpload;
    }

    protected static ?string $slug = 'members/file-import';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Mitglieder aus Datei importieren';

    protected string $view = 'filament.pages.member-file-import';

    public $file;

    public array $previewCounts = [];

    public array $importErrors = [];

    #[Locked]
    public ?string $fingerprint = null;

    public static function canAccess(): bool
    {
        return MemberManagement::canAccess()
            && auth()->user()->can('members.create')
            && auth()->user()->can('members.update');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function hydrate(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function updatingFile(): void
    {
        $this->ensurePrivateStorage();
        if ($this->file && ! $this->deleteTemporaryFile()) {
            throw ValidationException::withMessages(['file' => 'Die vorherige Datei konnte nicht gelöscht werden.']);
        }
    }

    public function _startUpload($name, $fileInfo, $isMultiple)
    {
        abort_unless(static::canAccess(), 403);
        $this->ensurePrivateStorage();

        return $this->startFileUpload($name, $fileInfo, $isMultiple);
    }

    public function updatedFile(): void
    {
        $this->reset('fingerprint', 'previewCounts', 'importErrors');
    }

    public function downloadTemplate(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, array_keys(MemberFileImport::COLUMNS), ';', '"', '');
            fclose($stream);
        }, 'mitglieder-vorlage.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function previewFile(MemberFileImport $import): void
    {
        abort_unless(static::canAccess(), 403);
        $this->ensurePrivateStorage();
        $this->reset('fingerprint', 'previewCounts', 'importErrors');
        $this->validate(
            ['file' => ['required', 'file', 'extensions:csv,xlsx']],
            [
                'file.required' => 'Bitte eine Datei auswählen.',
                'file.file' => 'Die ausgewählte Datei ist ungültig.',
                'file.extensions' => 'Bitte eine CSV- oder XLSX-Datei auswählen.',
            ],
        );

        try {
            $preview = $import->preview($this->file->getRealPath(), strtolower($this->file->getClientOriginalExtension()));
            $this->previewCounts = $preview['counts'];
            $this->importErrors = $preview['errors'];
            if ($preview['errors'] === []) {
                $this->fingerprint = $preview['fingerprint'];
            }
        } catch (OpenSpoutException $exception) {
            report($exception);
            $this->importErrors = ['Die Datei konnte nicht gelesen werden. Bitte Dateiformat und Inhalt prüfen.'];
        } catch (MemberFileImportException $exception) {
            $this->importErrors = [$exception->getMessage()];
        }
    }

    public function confirmImport(MemberFileImport $import): void
    {
        abort_unless(static::canAccess(), 403);
        $this->ensurePrivateStorage();
        abort_unless($this->fingerprint !== null && $this->file !== null, 422);

        try {
            $counts = $import->confirm($this->file->getRealPath(), strtolower($this->file->getClientOriginalExtension()), $this->fingerprint);
        } catch (OpenSpoutException $exception) {
            report($exception);
            $this->reset('fingerprint');
            $this->importErrors = ['Die Datei konnte nicht gelesen werden. Bitte erneut prüfen.'];

            return;
        } catch (MemberFileImportException $exception) {
            $this->reset('fingerprint');
            $this->importErrors = [$exception->getMessage()];

            return;
        }

        $deleted = $this->deleteTemporaryFile();
        $this->reset('file', 'fingerprint', 'previewCounts', 'importErrors');
        Notification::make()
            ->title("Import abgeschlossen: {$counts['new']} neu, {$counts['changed']} geändert.")
            ->success()
            ->send();
        if (! $deleted) {
            Notification::make()
                ->title('Die temporäre Importdatei konnte nicht vollständig gelöscht werden.')
                ->warning()
                ->send();
        }
    }

    public function cancelImport(): void
    {
        abort_unless(static::canAccess(), 403);
        if ($this->file && ! $this->deleteTemporaryFile()) {
            $this->importErrors = ['Die temporäre Importdatei konnte nicht vollständig gelöscht werden.'];

            return;
        }
        $this->reset('file', 'fingerprint', 'previewCounts', 'importErrors');
    }

    public function hasPrivateStorage(): bool
    {
        $disk = config('livewire.temporary_file_upload.disk') ?: config('filesystems.default');

        return config("filesystems.disks.{$disk}.driver") === 'local'
            && config("filesystems.disks.{$disk}.root") === storage_path('app/private');
    }

    private function ensurePrivateStorage(): void
    {
        abort_unless($this->hasPrivateStorage(), 503, 'Der Import benötigt den privaten lokalen Dateispeicher.');
    }

    private function deleteTemporaryFile(): bool
    {
        $metadata = FileUploadConfiguration::path($this->file->getFilename().'.json');
        $storage = Storage::disk(FileUploadConfiguration::disk());
        $fileDeleted = $this->file->delete();
        $metadataDeleted = ! $storage->exists($metadata) || $storage->delete($metadata);
        if (! $fileDeleted || ! $metadataDeleted) {
            Log::warning('Temporäre Mitgliederimportdatei konnte nicht vollständig gelöscht werden.');
        }

        return $fileDeleted && $metadataDeleted;
    }
}
