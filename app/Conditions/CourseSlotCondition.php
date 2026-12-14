<?php

namespace App\Conditions;

use App\Models\Course\CourseSlot;
use Binafy\LaravelDiscount\Contracts\DiscountCondition;
use Binafy\LaravelDiscount\Support\DiscountContext;

class CourseSlotCondition implements DiscountCondition
{
    public function __construct(private mixed $slotIds) {}

    public static function fromArray(array $config): static
    {
        return new static($config['slot_ids'] ?? null);
    }

    public function passes(DiscountContext $context): bool
    {
        if (! is_array($this->slotIds) || $this->slotIds === [] || ! array_is_list($this->slotIds)) {
            return false;
        }

        foreach ($this->slotIds as $id) {
            if (! is_int($id) || $id <= 0) {
                return false;
            }
        }

        $slots = $context->items();

        return $slots->isNotEmpty() && $slots->every(
            fn ($slot) => $slot instanceof CourseSlot && in_array($slot->id, $this->slotIds, true)
        );
    }

    public function message(): string
    {
        return 'Der Coupon gilt nicht für alle ausgewählten Termine.';
    }
}
