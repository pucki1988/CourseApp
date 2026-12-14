<?php

namespace App\Services\Course;

use App\Models\Course\Course;
use App\Models\Course\CourseBooking;
use App\Models\Course\CourseSlot;
use App\Models\User;
use Binafy\LaravelDiscount\Enums\DiscountType;
use Binafy\LaravelDiscount\Exceptions\DiscountException;
use Binafy\LaravelDiscount\Exceptions\DiscountConditionFailedException;
use Binafy\LaravelDiscount\Exceptions\DiscountExpiredException;
use Binafy\LaravelDiscount\Exceptions\DiscountNotActiveException;
use Binafy\LaravelDiscount\Exceptions\DiscountUsageLimitReachedException;
use Binafy\LaravelDiscount\Exceptions\DiscountNotFoundException;
use Binafy\LaravelDiscount\Exceptions\DiscountNotStartedException;
use Binafy\LaravelDiscount\Exceptions\InvalidDiscountConditionsException;
use Binafy\LaravelDiscount\Facades\LaravelDiscount;
use Binafy\LaravelDiscount\Models\Discount;
use Binafy\LaravelDiscount\Models\DiscountUsage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CourseCouponService
{
    public function slotOptions(?array $ids = null): array
    {
        $query = CourseSlot::query()->with('course')->orderBy('date')->orderBy('start_time');
        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }

        return $query->get()
            ->mapWithKeys(fn (CourseSlot $slot) => [
                $slot->id => ($slot->course?->title ?? 'Gelöschter Kurs').' – '.$slot->date->format('d.m.Y').
                    ($slot->start_time ? ' '.$slot->start_time->format('H:i') : ''),
            ])->all();
    }

    public function slotRestrictionLabel(Discount $discount): string
    {
        $rules = ($discount->conditions ?? [])['rules'] ?? [];
        if (! is_array($rules)) {
            return 'Ungültige Couponbedingungen';
        }

        foreach ($rules as $rule) {
            if (! is_array($rule) || ($rule['type'] ?? null) !== 'course_slots') {
                continue;
            }

            $ids = $rule['slot_ids'] ?? null;
            if (! is_array($ids) || $ids === []) {
                return 'Ungültige Terminbeschränkung';
            }

            $options = $this->slotOptions(array_filter($ids, fn ($id) => is_int($id) && $id > 0));

            return collect($ids)->map(fn ($id) => is_int($id) && $id > 0
                ? ($options[$id] ?? 'Gelöschter Termin #'.$id)
                : 'Ungültige Termin-ID')->implode(', ');
        }

        return 'Alle Termine';
    }

    public function withSlotRestriction(?array $conditions, array $slotIds): ?array
    {
        if ($slotIds === []) {
            return $conditions;
        }

        $conditions ??= [];
        $conditions['rules'][] = ['type' => 'course_slots', 'slot_ids' => array_map('intval', $slotIds)];

        return $conditions;
    }

    public function priceForCourse(Course $course, User $user): int
    {
        return max(0, (int) round(((float) $course->price - ($user->isMember() ? (float) $course->member_discount : 0)) * 100));
    }

    /**
     * @param  iterable<CourseSlot>  $slots
     * @return list<int>
     */
    public function pricesForSlots(Course $course, User $user, iterable $slots): array
    {
        $memberDiscount = $user->isMember() ? (float) $course->member_discount : 0;
        $prices = [];
        foreach ($slots as $slot) {
            $prices[] = max(0, (int) round(((float) $slot->price - $memberDiscount) * 100));
        }

        return $prices;
    }

    /**
     * @param  list<int>  $prices
     * @return array{code: string, discount: int, usage_id: int|null}
     */
    public function preview(string $code, User $user, array $prices, iterable $slots = []): array
    {
        $discount = $this->findDiscount($code);

        return $this->evaluate($discount, $user, $prices, false, $slots);
    }

    /**
     * @param  list<int>  $prices  Prices in cents after the member discount.
     * @return array{code: string, discount: int, usage_id: int|null}
     */
    public function redeem(string $code, User $user, array $prices, iterable $slots = []): array
    {
        $discount = $this->findDiscount($code, true);

        return $this->evaluate($discount, $user, $prices, true, $slots);
    }

    private function findDiscount(string $code, bool $lock = false): Discount
    {
        $query = Discount::query()->where('code', strtoupper(trim($code)));
        if ($lock) {
            $query->lockForUpdate();
        }
        $discount = $query->first();
        if (! $discount || ! in_array($discount->type, [DiscountType::Fixed, DiscountType::Percentage, DiscountType::BuyXGetY], true)) {
            throw ValidationException::withMessages(['coupon_code' => 'Der Coupon ist ungültig oder für Kursbuchungen nicht verfügbar.']);
        }

        return $discount;
    }

    /**
     * @param  list<int>  $prices
     * @return array{code: string, discount: int, usage_id: int|null}
     */
    private function evaluate(Discount $discount, User $user, array $prices, bool $redeem, iterable $slots): array
    {
        $total = array_sum($prices);
        $usageId = null;
        $payload = ['currency' => 'EUR', 'items' => collect($slots)];

        try {
            if ($redeem) {
                $result = LaravelDiscount::apply(
                    $discount,
                    $total / 100,
                    $user,
                    quantity: count($prices),
                    payload: $payload,
                );
                $amount = (int) round($result->discountAmount * 100);
            } else {
                LaravelDiscount::validate($discount, $total / 100, $user, quantity: count($prices), payload: $payload);
                $amount = (int) round(LaravelDiscount::calculate($discount, $total / 100, count($prices)) * 100);
            }

            $amount = min($total, max(0, $amount));
            if ($amount === 0) {
                throw ValidationException::withMessages(['coupon_code' => 'Der Coupon gewährt für diese Buchung keinen Rabatt. Die Voraussetzungen für den Rabatt sind nicht erfüllt.']);
            }

            if ($redeem) {
                $usageId = LaravelDiscount::redeem($discount, $user, $amount / 100)->getKey();
            }
        } catch (DiscountConditionFailedException $e) {
            throw ValidationException::withMessages(['coupon_code' => $e->getCondition() instanceof \App\Conditions\CourseSlotCondition
                ? $e->getMessage()
                : 'Eine oder mehrere Bedingungen für den Coupon sind nicht erfüllt.']);
        } catch (DiscountExpiredException $e) {
            throw ValidationException::withMessages(['coupon_code' => "Der Coupon {$e->getDiscount()->code} ist abgelaufen."]);
        } catch (DiscountNotActiveException $e) {
            throw ValidationException::withMessages(['coupon_code' => "Der Coupon {$e->getDiscount()->code} ist nicht aktiv."]);
        } catch (DiscountUsageLimitReachedException $e) {
            throw ValidationException::withMessages(['coupon_code' => "Du hast den Coupon {$e->getDiscount()->code} bereits verwendet oder er hat sein Einlösungslimit erreicht."]);
        } catch (DiscountNotFoundException $e) {
            throw ValidationException::withMessages(['coupon_code' => "Der Coupon {$e->getDiscount()->code} wurde nicht gefunden."]);
        } catch (DiscountNotStartedException $e) {
            throw ValidationException::withMessages(['coupon_code' => "Der Couponzeitraum ist noch nicht aktiv."]);
        }
        catch (InvalidDiscountConditionsException $e) {
            throw ValidationException::withMessages(['coupon_code' => "Eine oder mehrere Bedingungen für den Coupon sind nicht erfüllt."]);
        }
        catch (DiscountException $e) {
            throw ValidationException::withMessages(['coupon_code' => 'Der Coupon ist ungültig, abgelaufen oder sein Einlösungslimit ist erreicht.']);
        }
        return ['code' => $discount->code, 'discount' => $amount, 'usage_id' => $usageId];
    }

    public function releaseForBooking(CourseBooking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $lockedBooking = CourseBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $usageId = $lockedBooking->coupon_usage_id;

            if ($usageId === null) {
                return;
            }

            $usage = DiscountUsage::query()->lockForUpdate()->find($usageId);

            if ($usage && (int) $usage->user_id !== (int) $lockedBooking->user_id) {
                throw new \LogicException('The coupon usage does not belong to the booking user.');
            }

            if ($usage) {
                Discount::query()->whereKey($usage->discount_id)->decrement('used_count');
                $usage->delete();
            }

            $lockedBooking->update(['coupon_usage_id' => null]);
        });
    }

    /**
     * Distribute cents proportionally, preserving the exact total.
     *
     * @param  list<int>  $prices
     * @return list<int>
     */
    public function allocate(int $amount, array $prices): array
    {
        $total = array_sum($prices);
        if ($total === 0) {
            return array_fill(0, count($prices), 0);
        }

        $shares = [];
        $remainders = [];
        foreach ($prices as $index => $price) {
            $product = $amount * $price;
            $shares[$index] = intdiv($product, $total);
            $remainders[$index] = $product % $total;
        }
        arsort($remainders);
        $remaining = $amount - array_sum($shares);
        foreach (array_keys($remainders) as $index) {
            if ($remaining-- <= 0) {
                break;
            }
            $shares[$index]++;
        }
        ksort($shares);

        return array_values($shares);
    }
}
