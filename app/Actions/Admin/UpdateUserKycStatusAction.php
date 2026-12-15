<?php

namespace App\Actions\Admin;

use App\Models\User;

class UpdateUserKycStatusAction
{
    public function __invoke(User $target, string $kycStatus): User
    {
        $target->update([
            'kyc_status' => strtoupper($kycStatus),
        ]);

        return $target->fresh();
    }
}
