<?php

namespace App\Services\Course;

use App\Models\Course\Course;
use App\Models\Course\CourseSlot;
use App\Models\Course\CourseBooking;
use App\Models\Course\CourseBookingSlot;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Actions\CourseBooking\UserCancelBookingSlotAction;
use App\Services\Loyalty\LoyaltyPointService;

class CourseBookingService
{

    public function __construct(
        
    ) {}
    /**
     * Buchung starten – entscheidet zwischen WholeCourse und PerSlot
     */
    public function store(Request $request, Course $course)
    {
        if ($course->booking_type === 'per_course') {
            return $this->bookWholeCourse($course, $request);
        }

        return $this->bookPerSlot($request, $course);
    }

    public function cancelBookingSlot(CourseBooking $courseBooking,CourseBookingSlot $courseBookingSlot){
        
        $action = app(UserCancelBookingSlotAction::class);
        $action->execute($courseBooking,$courseBookingSlot);
    }

    /**
     * Einzelne Buchung mit Relationen laden
     */
    public function loadBooking(CourseBooking $courseBooking)
    {
        if (!auth()->user()->hasAnyRole('admin', 'manager')
        && $courseBooking->user_id !== auth()->id()
        ) {
            abort(403);
        }
        
        return $courseBooking->load([
        'course',
        'course.slots' => function ($q) {
            $q->orderBy('date')
              ->orderBy('start_time');
        },
        'bookingSlots',
                'payments',
        ]);
    }

    


    /**
     * Ganze Kursbuchung
     */
    public function bookWholeCourse(Course $course, ?Request $request = null)
    {
        return DB::transaction(function () use ($course, $request) {
        $slots = $course->slots()->where('status', 'active')->lockForUpdate()->get();
        $bookingCount = $course->bookings()
            ->whereIn('status', ['paid', 'partially_refunded'])
            ->count();

        if($bookingCount >= $course->capacity)
        {
            throw new \Exception("Kurs {$course->title} ist ausgebucht");
        }

            $user=auth('sanctum')->user();
            $isMember = $user && $user->isMember();
            
            $discount=0;
            if($isMember){
                $discount=$course->member_discount;
            }

        

        $coupon = null;
        $price = $course->price - $discount;
        if ($request && filled($request->input('coupon_code'))) {
            $couponService = app(CourseCouponService::class);
            $price = $couponService->priceForCourse($course, $user) / 100;
            $coupon = $couponService->redeem(
                trim($request->input('coupon_code')),
                $user,
                [(int) round($price * 100)],
                $slots
            );
            $price -= $coupon['discount'] / 100;
        }

        $booking = CourseBooking::create([
            'user_id'     => auth()->id(),
            'user_name' => $user->name,
            'course_id'   => $course->id,
            'course_title' => $course->title,
            'total_price' => $price,
            'coupon_code' => $coupon['code'] ?? null,
            'coupon_discount' => $coupon ? $coupon['discount'] / 100 : null,
            'coupon_usage_id' => $coupon['usage_id'] ?? null,
            'booking_type' => $course->booking_type
        ]);

        foreach ($slots as $slot) {

            $booking->bookingSlots()->create([
                'course_slot_id' => $slot->id,
                'price'          => 0
            ]);
        }

        return $booking;
        });
    }


    /**
     * Slot-basierte Buchung
     */
    public function bookPerSlot(Request $request, Course $course): mixed
    {

        return DB::transaction(function () use ($request, $course): CourseBooking {
            $selectedSlots = CourseSlot::where('course_id', $course->id)->whereIn('id', $request->slots)->where('status','active')
            ->lockForUpdate()
            ->get();

            if($selectedSlots->count() === 0){
                throw new \Exception("Kein Slot ausgewählt");
            }

            if ($selectedSlots->count() !== count(array_unique($request->slots))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'slots' => 'Ein ausgewählter Termin ist nicht verfügbar oder gehört nicht zu diesem Kurs.',
                ]);
            }


            $createBookingSlots = [];
            $totalPrice   = 0;
            $user=auth('sanctum')->user();
            $isMember = $user && $user->isMember();
            
            $discount=0;
            if($isMember){
                $discount=$course->member_discount;
            }

            foreach ($selectedSlots as $slot) {
                $bookedSlotsCount = $slot->bookingSlots()
                    ->where('status', 'booked')
                    ->count();

                if ($bookedSlotsCount >= $slot->capacity) {
                    throw new \Exception("Termin {$slot->id} ist ausgebucht");
                }

                // Check if user already booked this slot
                $userAlreadyBooked = CourseBookingSlot::where('course_slot_id', $slot->id)
                    ->where('status', 'booked')
                    ->whereHas('booking', function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                    })
                    ->exists();

                if ($userAlreadyBooked) {
                    throw new \Exception("Sie haben diesen Termin bereits gebucht");
                }

                $createBookingSlots[] = $slot;

                $slotPrice = $slot->price - $discount;
                $totalPrice += $slotPrice;
            }


            

            $coupon = null;
            $couponPrices = [];
            if (filled($request->input('coupon_code'))) {
                $couponService = app(CourseCouponService::class);
                $prices = $couponService->pricesForSlots($course, $user, $createBookingSlots);
                $coupon = $couponService->redeem(trim($request->input('coupon_code')), $user, $prices, $createBookingSlots);
                $discountShares = $couponService->allocate($coupon['discount'], $prices);
                foreach ($prices as $index => $price) {
                    $couponPrices[] = $price - $discountShares[$index];
                }
                $totalPrice = array_sum($couponPrices) / 100;
            }

            $pointsToRedeem = 0;
            $pointValueEur = (float) config('loyalty.point_value_eur', 0.01);
            $use_loyalty = (boolean) $request->input('use_loyalty', false);

            if ($use_loyalty && ! $coupon && $user && $user->loyaltyAccount && $pointValueEur > 0) {
                $account = $user->loyaltyAccount;
                $maxPointsByPrice = (int) floor($totalPrice / $pointValueEur);
                
                $pointsToRedeem = min($account->balance(), $maxPointsByPrice, $account->balance());
                $discountFromPoints = $pointsToRedeem * $pointValueEur;
                $totalPrice = max(0, $totalPrice - $discountFromPoints);
            }

            $booking = CourseBooking::create([
                'user_id'     => auth()->id(),
                'user_name' => $user->name,
                'course_id'   => $course->id,
                'course_title' => $course->title,
                'total_price' => $totalPrice,
                'booking_type' => $course->booking_type,
                'redeemed_points' => $pointsToRedeem,
                'coupon_code' => $coupon['code'] ?? null,
                'coupon_discount' => $coupon ? $coupon['discount'] / 100 : null,
                'coupon_usage_id' => $coupon['usage_id'] ?? null,
            ]);

            if ($pointsToRedeem > 0 && $user && $user->loyaltyAccount) {
                $loyaltyService = app(LoyaltyPointService::class);
                $loyaltyService->redeem(
                    $user->loyaltyAccount,
                    $pointsToRedeem,
                    'redeem',
                    'sport',
                    $booking,
                    'Einlösung für Kursbuchung'
                );
            }

            $refundPrices = $coupon
                ? $couponService->allocate((int) round($totalPrice * 100), $couponPrices)
                : [];
            foreach ($createBookingSlots as $index => $slot) {

                if ($slot->status !== 'active') {
                    continue; // überspringe inaktive Slots
                }
                $booking->bookingSlots()->create([
                    'course_slot_id' => $slot->id,
                    'price'          => $coupon ? $couponPrices[$index] / 100 : ($slot->price - $discount),
                    'coupon_refund_price' => $coupon ? $refundPrices[$index] / 100 : null,
                ]);
            }
            return $booking;
        });

    }


    /**
     * Liste der Buchungen
     */
    public function listBookings(array $filters = [], int $perPage = 10)
    {
        $query=CourseBooking::with(['course','bookingSlots.slot','user','payments']);

        $user = auth()->user();

        if ($user->can('coursebookings.view')) {
            // alle Buchungen sichtbar
        } elseif ($user->can('coursebookings.view.own')) {
            $query->where('user_id', $user->id);
        } else {
            abort(403);
        }

         $query->where(function ($statusQuery) {
            $statusQuery->whereHas('payments', function ($paymentQuery) {
                $paymentQuery->whereIn('status', ['pending', 'open', 'paid']);
            })->orWhereIn('payment_status', ['pending', 'open', 'paid']);
         });

        if (!empty($filters['status'])) {
            $query->where('status',$filters['status']);
        }

        if (!empty($filters['bookingId'])) {
            $query->where('id',$filters['bookingId']);
        }

        if (!empty($filters['username'])) {
            $query->whereHas('user', function ($q) use ($filters) {
                $q->where('name', 'like', '%' . $filters['username'] . '%');
            });
        }



        $query->orderByDesc('created_at');


        return $query->paginate($perPage);
    }

    public function listBookingsFrontend()
    {
        $query=CourseBooking::with(['course','bookingSlots.slot','user','payments']);
        
        $query->where('user_id', auth()->user()->id);
        
        $query->where(function ($statusQuery) {
            $statusQuery->whereHas('payments', function ($paymentQuery) {
                $paymentQuery->whereIn('status', ['pending', 'open', 'paid']);
            });
        });

        $query->orderByDesc('created_at');

        return $query->get();
    }

    /**
     * Automatische Status-Neuberechnung
     */
    public function refreshBookingStatus(CourseBooking $booking)
    {
        
        $totalSlots = $booking->bookingSlots()->count();
        $refundedSlots = $booking->bookingSlots()
            ->where('status', 'refunded')
            ->count();

        $canceledSlots = $booking->bookingSlots()
            ->where('status', 'canceled')
            ->count();

        if (($refundedSlots + $canceledSlots)  === 0) {
            $booking->update(['status' => 'paid']);
            return;
        }

        if (($refundedSlots + $canceledSlots)  < $totalSlots) {
            $booking->update(['status' => 'partially_refunded']);
            return;
        }

            $booking->update(['status' => 'refunded']);
        }
}