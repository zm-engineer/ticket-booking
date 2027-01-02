<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class SearchTripsRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'origin' => ['required', 'string', 'max:100'],
            'destination' => ['required', 'string', 'max:100'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    /** Midnight of the requested day, in the time zone of the travellers. */
    public function day(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('date'), config('booking.timezone'));
    }
}
