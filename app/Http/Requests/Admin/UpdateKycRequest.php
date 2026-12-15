<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateKycRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN';
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('kyc_status') && $this->has('kycStatus')) {
            $this->merge(['kyc_status' => $this->input('kycStatus')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kyc_status' => ['required', 'string', 'in:UNVERIFIED,PENDING,VERIFIED'],
        ];
    }
}
