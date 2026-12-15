<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CounterResponseRequest extends FormRequest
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
        if (! $this->has('offered_price') && $this->has('offeredPrice')) {
            $merge['offered_price'] = $this->input('offeredPrice');
        }
        if (! $this->has('offered_price') && $this->has('newOfferPrice')) {
            $merge['offered_price'] = $this->input('newOfferPrice');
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
            'action' => ['required', 'string', 'in:ACCEPT,REVISE,CANCEL'],
            'offered_price' => ['nullable', 'numeric', 'min:1'],
        ];
    }
}
