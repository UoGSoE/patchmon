<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;
use Illuminate\Translation\PotentiallyTranslatedString;

class SilenceWindow implements ValidationRule
{
    public function __construct(
        private ?string $startDate,
        private ?string $endDate,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->startDate || ! $this->endDate || ! strtotime($this->startDate) || ! strtotime($this->endDate)) {
            $fail('Pick a start and end date.');

            return;
        }

        $start = Carbon::parse($this->startDate)->startOfDay();
        $end = Carbon::parse($this->endDate)->endOfDay();

        if ($end->isPast()) {
            $fail('End date must be today or later.');

            return;
        }

        if ($end->lessThan($start)) {
            $fail('End date must be on or after start date.');
        }
    }
}
