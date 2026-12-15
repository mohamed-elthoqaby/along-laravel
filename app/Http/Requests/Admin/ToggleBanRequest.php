<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ToggleBanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('is_banned') && $this->has('isBanned')) {
            $this->merge(['is_banned' => $this->input('isBanned')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'is_banned' => ['required', 'boolean'],
        ];
    }
}
