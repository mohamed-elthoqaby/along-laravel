<?php

namespace App\Actions\Admin;

use App\Actions\Rides\CancelRideCascadeAction;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ToggleUserBanAction
{
    public function __construct(
        private readonly CancelRideCascadeAction $cancelRideCascade,
    ) {}

    public function __invoke(User $admin, User $target, bool $ban): User
    {
        if ($admin->id === $target->id && $ban) {
            throw new HttpException(422, 'Administrators cannot ban their own account.');
        }

        return DB::transaction(function () use ($target, $ban) {
            $target->update(['is_banned' => $ban]);

            if ($ban) {
                $activeRides = Ride::where('driver_id', $target->id)
                    ->where('status', 'OPEN')
                    ->get();

                foreach ($activeRides as $ride) {
                    ($this->cancelRideCascade)($ride);
                }
            }

            return $target->fresh();
        });
    }
}
