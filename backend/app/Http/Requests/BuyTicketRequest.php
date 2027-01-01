<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BuyTicketRequest extends FormRequest
{
    /** The key travels in a header, so it is copied here to validate it with the other fields. */
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'hold_token' => ['required', 'string', 'uuid'],
            'passenger_name' => ['required', 'string', 'max:150'],
            'idempotency_key' => ['required', 'string', 'uuid'],
        ];
    }
}
