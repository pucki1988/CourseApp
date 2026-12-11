
<?php

use App\Models\Course\Course;
use Livewire\Volt\Component;
use App\Services\Course\CourseBookingSlotService;
use App\Services\Course\CourseSlotService;
use App\Models\Course\CourseBookingSlot;
use App\Models\Course\CourseSlot;
use App\Actions\Course\CancelCourseSlotAction;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\CheckinToken;
use App\Models\Member\Card;
use Flux\Flux;

new class extends Component {

    public $bookSlots = null;
    public bool $isTrainerView = false;
    public $search = '';
    public $coachId = null;
    public $perPage = 10;
    public bool $showCallout = false;
    public string $calloutMessage = '';
    public string $calloutHeading = 'Erfolg';

    public ?CourseSlot $activeSlot = null;

    public bool $scanLocked = false;

    public string $scanValue = '';
    public ?string $message = null;
    public string $state = 'idle'; // idle, success, error

    
    public ?CourseSlot $slotToCancel = null;
    public string $cancelReason = "";
    public array $slotToReschedule = [];
    public ?CourseSlot $showSlot=null;
    

    public function mount(CourseSlotService $courseSlotService)
    {
        $this->isTrainerView = request()->routeIs('course_management.coachview.trainer');

        #$this->authorize('viewAny', CourseSlot::class);
        $this->loadSlots($courseSlotService);
    }

    
    public function confirmCancel(CourseSlot $slot)
    {
        $this->slotToCancel = $slot;
        Flux::modal('confirm')->show();
    }

    public function cancel(CourseSlotService $courseSlotService,CancelCourseSlotAction $courseSlotAction)
    {
        if (!$this->slotToCancel) return;
        $this->authorize('cancel', $this->slotToCancel);
        $courseSlotAction->execute($this->slotToCancel, $this->cancelReason ?? "");
        
        // Modal schließen
        Flux::modal('confirm')->close();
        $this->slotToCancel = null;
        $this->cancelReason = "";

        // Liste neu laden
        $this->loadSlots($courseSlotService);

        // Optional: Toast / Notification
        $this->calloutHeading = 'Termin wurde abgesagt';
        $this->showCallout = true;
    }

    public function confirmReschedule(CourseSlot $slot)
    {
        $this->slotToReschedule =[
        'id'          => $slot->id,
        'date'        => $slot->date?->format('Y-m-d'),
        'start_time'  => $slot->start_time?->format('H:i'),
        'end_time'    => $slot->end_time?->format('H:i')
        ];
        Flux::modal('reschedule')->show();
    }

    public function reschedule(CourseSlotService $courseSlotService)
    {
        
        $courseSlotService->rescheduleSlot($this->slotToReschedule);

        // Modal schließen (Doku-konform)
        Flux::modal('reschedule')->close();

        // Optional: Toast / Notification
        $this->calloutHeading = 'Termin wurde verschoben';
        $this->showCallout = true;

        $this->loadSlots($courseSlotService);
        
    }


    public function loadSlots(CourseSlotService $service)
    {
        $filters = [];

        if ($this->isTrainerView) {
            $filters['coach_user_id'] = Auth::id();
        }

        $this->bookSlots = $service->listAllBookedSlotsBackend($filters);
    }

    public function hideCallout()
    {
        $this->showCallout = false;
    }

    public function showBookings(CourseSlot $slot){

        $this->reset(['message', 'state']);
        $this->showSlot=$slot;
        Flux::modal('bookings')->show();
    }

    public function checkInCourseBookingSlot(CourseBookingSlot $courseBookingSlot,CourseBookingSlotService $courseBookingSlotService){
            
            if($courseBookingSlot->booking->status ==="paid" ||  $courseBookingSlot->booking->status ==="partially_refunded"){
                $courseBookingSlotService->checkIn($courseBookingSlot);
                $this->state = 'success';
                $this->message = 'Check-in erfolgreich';
            }else{
                $this->state = 'error';
                $this->message = 'Buchung nicht bezahlt';
            }
    }

    public function openCheckin(int $slotId)
    {
        
        $this->reset(['message', 'state']);

        $this->activeSlot = CourseSlot::findOrFail($slotId);

        Flux::modal('checkin')->show();
        $this->dispatch('startScanner');
    }

    #[On('qrScanned')]
    public function qrScanned($value)
    {

        $this->scanValue = $value ?? null;
        // scanValue muss vorher vom JS gesetzt werden
        if (!$this->scanValue) {
            $this->state = 'error';
            $this->message = 'Kein QR-Code erkannt';
            return;
        }

        $this->reset(['message', 'state']);

        try {
            if (!$this->activeSlot) {
                throw new \Exception('Kein Slot aktiv');
            }

            $checkinToken = CheckinToken::query()
                ->where('token', $this->scanValue)
                ->whereIn('tokenable_type', [User::class, Card::class])
                ->whereNull('revoked_at')
                ->first();

            if (!$checkinToken) {
                throw new \Exception('QR-Code ungültig oder Token nicht aktiv');
            }

            if ($checkinToken->tokenable_type === User::class) {
                $userId = $checkinToken->tokenable_id;
            } else {
                // Card → Member → User
                $card = Card::with('member')->find($checkinToken->tokenable_id);
                if (!$card || !$card->active) {
                    throw new \Exception('Karte ist gesperrt oder nicht gefunden');
                }
                if (!$card->member || !$card->member->user_id) {
                    throw new \Exception('Karte keinem User zugeordnet');
                }
                $userId = $card->member->user_id;
            }

            $baseQuery = $this->activeSlot
            ->bookingSlots()
            ->whereHas('booking', function ($q) use ($userId) {
                $q->where('user_id', $userId)
                ->whereIn('status', ['paid', 'partially_refunded']);
            });

            $hasBooking=(clone $baseQuery)
                ->where('status', 'booked')
                ->whereNull('checked_in_at')
                ->first();

             if (!$hasBooking) {

                $bookingSlotRefunded = (clone $baseQuery)
                    ->whereIn('status', ['refunded','refund_failed'])
                    ->first();

                if($bookingSlotRefunded){
                    throw new \Exception('Termin wurde zurückerstattet');
                }

                $alreadyCheckedIn = (clone $baseQuery)
                ->where('status', 'booked')
                ->whereNotNull('checked_in_at')
                ->exists();

                if ($alreadyCheckedIn) {
                    // nichts tun – Scan wurde bereits verarbeitet
                    throw new \Exception('Teilnehmer wurde bereits eingecheckt');
                }
                
                throw new \Exception('Buchung wurde vollständig zurückerstattet');
            }

             
            try {

                $lock = Cache::lock('qr-scan-user-' . $userId, 5);

                if (! $lock->get()) {
                    return;
                }

                $bookingSlot = (clone $baseQuery)
                    ->where('status', 'booked')
                    ->whereNull('checked_in_at')
                    ->orderBy('created_at')
                    ->first();

                if (!$bookingSlot) {

                    $refundedSlot = (clone $baseQuery)
                    ->whereIn('status', ['refunded','refund_failed'])
                    ->whereNull('checked_in_at')
                    ->first();

                    if($refundedSlot){
                        throw new \Exception('Termin wurde zurückerstattet');
                    }


                    throw new \Exception('Keine gültige Buchung für diesen Termin');
                }

                app(\App\Services\Course\CourseBookingSlotService::class)->checkIn($bookingSlot);

                $this->state = 'success';
                $this->message = 'Check-in erfolgreich';
            }
            finally{
                optional($lock ?? null)->release();
            }

        } catch (\Throwable $e) {
            $this->state = 'error';
            $this->message = $e->getMessage();
        } finally {
            
            $this->dispatch('restartScanner');
        }

        // Reset für nächsten Scan
        $this->scanValue = '';
    }

    public function closeCheckin()
    {
        $this->dispatch('stopScanner');
        Flux::modal('checkin')->close();
        $this->reset(['activeSlot', 'message', 'state']);
    }
};
?>

<section class="w-full">
    @include('partials.courses-heading')

    <x-courses.layout
        :heading="$isTrainerView ? __('Trainertermine') : __('Alle Termine')"
        :subheading="$isTrainerView ? __('Deine zugewiesenen Kurse') : __('Alle gebuchten Kurstermine')"
    >
        @if(\App\Filament\Pages\CourseManagement::canAccess())
            <div class="text-end mb-3">
                <flux:button href="{{ \App\Filament\Pages\CourseManagement::getUrl() }}">Filament-Ansicht</flux:button>
            </div>
        @endif
        @if($showCallout)
            <flux:callout wire:poll.3000ms="hideCallout" variant="success" icon="check-circle" class="my-2" heading="{{ $calloutHeading }}"/>
        @endif
        <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div class="grid auto-rows-min gap-4 xl:grid-cols-3">
            @forelse($bookSlots ?? [] as $slot)
            <div class="relative  rounded-xl border border-neutral-200 dark:border-neutral-700 p-4 flex flex-col justify-between">

                <div class="flex">
                    <div class="flex-1">
                    <flux:heading size="lg">{{ $slot->course->title }} 
                    </flux:heading>

                    <div class="mb-2">
                    <flux:tooltip content="Status des Termins">
                    <flux:badge size="sm">{{ $slot->status }} </flux:badge>
                    </flux:tooltip>
                    @if($slot->rescheduled_at !== null)
                    <flux:tooltip content="Wurde am {{ $slot->rescheduled_at->format('d.m.Y') }} auf diesen Termin verschoben">
                    <flux:badge size="sm">verschoben</flux:badge>
                    </flux:tooltip>
                    @endif
                    </div>
                    
                    <flux:text class="mt-2">
                    <flux:badge icon="calendar">{{ $slot->date->format('d.m.Y') }}</flux:badge> 
                    <flux:badge class="ms-1" icon="clock">{{ $slot->start_time->format('H:i') }} – {{ $slot->end_time->format('H:i') }}</flux:badge> 
                    </flux:text>
                    @can('update', $slot)
                    <flux:text class="mt-2">
                    Zusagen <flux:badge icon="information-circle" wire:click="showBookings({{ $slot }})">{{ $slot->bookingSlots()->where('status', 'booked')->count()  }} / {{ $slot->course->capacity }}</flux:badge>
                    </flux:text>
                    @endcan

                    @cannot('update', $slot)
                    <flux:text class="mt-2">
                    Zusagen <flux:badge icon="information-circle">{{ $slot->bookingSlots()->where('status', 'booked')->count()  }} / {{ $slot->course->capacity }}</flux:badge>
                    </flux:text>
                    @endcannot
                    
                    
                    
                    @if(!$isTrainerView)
                    <flux:text class="mt-2">
                    Coach<flux:badge>
                    @if($slot->course?->coach === null)
                    nicht festgelegt
                    @else
                    {{ $slot->course?->coach?->name }}
                    @endif
                    </flux:badge>
                    </flux:text>
                    @endif
                    
                    </div>
                </div>

                @if($slot->status ==='active')
                @canany(['reschedule','checkin','cancel'], $slot)
                <div class="flex gap-2">
                    <flux:spacer />
                    <flux:dropdown position="top">
                        <flux:button size="sm" icon:trailing="ellipsis-vertical"></flux:button>
                    <flux:menu>
                    @can('reschedule', $slot)
                    <flux:menu.item icon="chevron-double-right" wire:click="confirmReschedule({{ $slot }})">Verschieben</flux:menu.item>
                    @endcan
                    @can('cancel', $slot)
                    <flux:menu.item icon="x-mark" wire:click="confirmCancel({{ $slot }})">Absagen</flux:menu.item>
                    @endcan
                    @can('checkin', $slot)
                    <flux:menu.item icon="qr-code" wire:click="openCheckin({{ $slot->id }})">Check In</flux:menu.item>
                     @endcan
                    </flux:menu>
                    </flux:dropdown>
                </div>
                @endcanany
                 
                @endif
                
            </div>
        @empty
            <div class="col-span-3 text-neutral-500">
                Es sind keine bevorstehenden Termine vorhanden.
            </div>
        @endforelse
        </div>
        
        </div>

        <!-- 🔥 Bestätigungsmodal -->
    <flux:modal name="confirm" >
        <flux:heading size="lg">Termin absagen</flux:heading>

        <flux:text class="mt-2">
            Bist du sicher, dass du diesen Termin absagen möchtest?
        </flux:text>

        <flux:input class="mt-2" type="text" label="Grund für die Absage" wire:model="cancelReason" />

        <div class="flex justify-end gap-3 mt-6">
            <flux:modal.close>
            <flux:button
                variant="ghost"
            >
                Abbrechen
            </flux:button>
            </flux:modal.close>
            <flux:button
                variant="danger"
                wire:click="cancel"
            >
                Absagen
            </flux:button>
        </div>
    </flux:modal>

    <flux:modal name="reschedule" flyout>
        <form wire:submit="reschedule">
        
        <flux:heading size="lg" class="mb-2">Termin verschieben</flux:heading>

        <flux:input class="mb-2" type="date" label="Datum" wire:model="slotToReschedule.date"  />
        <flux:input class="mb-2" type="time" label="Beginn" wire:model="slotToReschedule.start_time"  />
        <flux:input class="mb-2" type="time" label="Ende" wire:model="slotToReschedule.end_time"  />

        <div class="mt-4 flex justify-end space-x-2">
            <flux:modal.close>
            <flux:button
                variant="ghost"
            >
                Abbrechen
            </flux:button>
            </flux:modal.close>

            <flux:button type="submit" variant="primary">
                Verschieben
            </flux:button>
        </div>
    </form>
    </flux:modal>
    {{-- MODAL --}}
        <flux:modal name="checkin" :dismissible="false" @close="closeCheckin">
            @if($activeSlot)
                <div class="space-y-4">

                    <flux:heading size="lg">
                        {{ $activeSlot->course->title }}
                    </flux:heading>

                    <flux:text>
                        {{ $activeSlot->date->format('d.m.Y') }}
                        |
                        {{ $activeSlot->start_time->format('H:i') }}
                        –
                        {{ $activeSlot->end_time->format('H:i') }}
                    </flux:text>

                    {{-- QR Scanner --}}
                    <div id="qr-reader" class="w-full"></div>

                    {{-- Feedback --}}
                    @if($message)
                        <flux:callout
                            variant="{{ $state === 'success' ? 'success' : 'danger' }}">
                            {{ $message }}
                        </flux:callout>
                    @endif

                    <div class="flex justify-end">
                        <flux:button variant="ghost" wire:click="closeCheckin">
                            Schließen
                        </flux:button>
                    </div>

                </div>
            @endif
        </flux:modal>
    

    @include('partials.booking-name-show')
        
    </x-courses.layout>
</section>

<script src="https://unpkg.com/html5-qrcode"></script>

<script>
let qrScanner = null;
let scanLocked = false;

// NEU:
window.qrScanner = window.qrScanner ?? null;
window.scanLocked = window.scanLocked ?? false;

function startScanner() {
    if (qrScanner) return; // 🚫 schon aktiv

    qrScanner = new Html5Qrcode("qr-reader");

        qrScanner.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: 250 },
            decodedText => {

                if (scanLocked) return;

                scanLocked = true;
                Livewire.dispatch('qrScanned', {
                    value: decodedText
                });
            }
        ).catch(err => {
            console.error('Scanner start error', err);
        });
}

function stopScanner() {
    if (!qrScanner) return;

    qrScanner.stop()
            .then(() => {
                qrScanner.clear();
                qrScanner = null;
            })
            .catch(() => {
                qrScanner = null;
            });
}

function restartScanner() {
    stopScanner();
    setTimeout(() => {
        scanLocked = false;
        startScanner();
    }, 2500); // ⏱️ Cooldown
}

/* Livewire Events */
if (!window.__qrListenersRegistered) {
    window.__qrListenersRegistered = true;
    window.addEventListener('startScanner', startScanner);
    window.addEventListener('stopScanner', stopScanner);
    window.addEventListener('restartScanner', restartScanner);
    window.addEventListener('flux:modal-closed', () => { stopScanner(); });
}
</script>