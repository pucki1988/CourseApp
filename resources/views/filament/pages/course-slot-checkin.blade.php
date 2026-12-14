<div
    x-data="{
        scanner: null,
        disposed: false,
        busy: false,
        error: '',
        async init() {
            try {
                if (! window.Html5Qrcode) {
                    window.courseQrLibrary = window.courseQrLibrary || new Promise((resolve, reject) => {
                        const script = document.createElement('script');
                        script.src = 'https://unpkg.com/html5-qrcode';
                        script.onload = resolve;
                        script.onerror = () => reject(new Error('Die Scanner-Bibliothek konnte nicht geladen werden.'));
                        document.head.appendChild(script);
                    });
                    await window.courseQrLibrary;
                }
                if (this.disposed) return;
                this.scanner = new Html5Qrcode(this.$refs.reader.id);
                await this.scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: 250 },
                    async (value) => {
                        if (this.busy || this.disposed) return;
                        this.busy = true;
                        try {
                            await this.$wire.scanCheckIn(value);
                        } catch (error) {
                            this.error = 'Der Check-in konnte nicht übermittelt werden. Bitte erneut versuchen.';
                        } finally {
                            setTimeout(() => { this.busy = false; }, 2500);
                        }
                    }
                );
                if (this.disposed) await this.stop();
            } catch (error) {
                if (! this.disposed) {
                    this.error = error instanceof Error && error.message.includes('Bibliothek')
                        ? error.message
                        : 'Die Kamera konnte nicht gestartet werden. Bitte Kamerazugriff und HTTPS prüfen.';
                }
            }
        },
        async stop() {
            if (this.scanner && this.scanner.isScanning) {
                try {
                    await this.scanner.stop();
                    this.scanner.clear();
                } catch (error) {
                    console.error('Kamera konnte nicht gestoppt werden.', error);
                }
            }
        },
        destroy() {
            this.disposed = true;
            this.stop();
        },
    }"
    class="space-y-4"
>
    <p>
        {{ $slot->course->title }} · {{ $slot->date?->format('d.m.Y') ?? '–' }}
        · {{ $slot->start_time?->format('H:i') ?? '–' }} Uhr
    </p>
    <div wire:ignore>
        <div x-ref="reader" id="course-slot-qr-reader-{{ $slot->id }}" class="w-full"></div>
    </div>
    <p x-cloak x-show="error" x-text="error" role="alert" class="text-sm text-danger-600"></p>
</div>
