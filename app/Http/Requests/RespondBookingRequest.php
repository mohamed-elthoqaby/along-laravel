<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RespondBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if (! $this->has('action') && $this->has('decision')) {
            $merge['action'] = $this->input('decision');
        }
        if (! $this->has('counter_offer_price') && $this->has('counterOfferPrice')) {
            $merge['counter_offer_price'] = $this->input('counterOfferPrice');
        }
        if ($merge) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:ACCEPT,COUNTER_OFFER,REJECT'],
            'counter_offer_price' => ['nullable', 'numeric', 'min:1'],
        ];
    }
}
