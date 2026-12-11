<?php

namespace App\Rules;

use Binafy\LaravelDiscount\Models\Discount;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UniqueDiscountCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Discount::query()->whereRaw('UPPER(code) = ?', [strtoupper(trim((string) $value))])->exists()) {
            $fail('Dieser Coupon-Code ist bereits vergeben.');
        }
    }
}
