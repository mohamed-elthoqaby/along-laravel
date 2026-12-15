<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('live_location_sharing_enabled') && $this->has('liveLocationSharingEnabled')) {
            $this->merge(['live_location_sharing_enabled' => $this->input('liveLocationSharingEnabled')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'heading' => ['nullable', 'numeric'],
            'live_location_sharing_enabled' => ['nullable', 'boolean'],
        ];
    }
}
