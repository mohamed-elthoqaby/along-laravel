<?php

namespace App\Actions\Admin;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpdateUserRoleAction
{
    public function __invoke(User $admin, User $target, string $role): User
    {
        $role = strtoupper($role);

        if ($admin->id === $target->id && $role !== 'ADMIN') {
            throw new HttpException(422, 'Administrators cannot demote their own account.');
        }

        if ($target->role === 'ADMIN' && $role !== 'ADMIN') {
            $remainingAdmins = User::where('role', 'ADMIN')->where('id', '!=', $target->id)->count();
            if ($remainingAdmins < 1) {
                throw new HttpException(422, 'Cannot demote the last remaining platform administrator.');
            }
        }

        $target->update(['role' => $role]);

        return $target->fresh();
    }
}
