<?php

namespace App\Actions\Admin;

use App\Contracts\DashboardMetricsProviderInterface;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Ride;
use App\Models\StandbyRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GetDashboardMetricsAction implements DashboardMetricsProviderInterface
{
    public function __invoke(): array
    {
        return $this->getMetrics();
    }

    /**
     * @return array<string, mixed>
     */
    public function getMetrics(): array
    {
        $totalUsers = User::count();
        $pendingKycCount = User::where('kyc_status', 'PENDING')->count();
        $bannedUsersCount = User::where('is_banned', true)->count();
        $activeRidesCount = Ride::where('status', 'OPEN')->count();
        $totalRidesCount = Ride::count();
        $confirmedBookingsCount = Booking::where('status', 'CONFIRMED')->count();
        $totalBookingsCount = Booking::count();
        $waitingStandbyCount = StandbyRequest::whereIn('status', ['WAITING', 'OFFERED'])->count();
        $vehiclesCount = Vehicle::count();

        $grossFareVolume = (float) Booking::where('status', 'CONFIRMED')
            ->get(['agreed_price', 'offered_price', 'seats_booked'])
            ->sum(fn ($b) => (float) ($b->agreed_price ?? $b->offered_price ?? 0) * (int) $b->seats_booked);

        $avgRating = Review::avg('rating');
        $avgPlatformRating = $avgRating !== null ? round((float) $avgRating, 2) : null;

        // 7-day trend series
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $nextDay = $day->copy()->addDay();
            $trend[] = [
                'date' => $day->format('M d'),
                'isoDate' => $day->toDateString(),
                'rides' => Ride::whereBetween('created_at', [$day, $nextDay])->count(),
                'bookings' => Booking::whereBetween('created_at', [$day, $nextDay])->count(),
            ];
        }

        // Top active routes
        $topRoutes = Ride::query()
            ->select('origin_name', 'destination_name', DB::raw('COUNT(*) as trips_count'), DB::raw('AVG(price_per_seat) as avg_price'))
            ->groupBy('origin_name', 'destination_name')
            ->orderByDesc('trips_count')
            ->limit(5)
            ->get()
            ->map(fn ($r) => [
                'originName' => $r->origin_name,
                'destName' => $r->destination_name,
                'tripsCount' => (int) $r->trips_count,
                'avgPrice' => round((float) $r->avg_price),
            ])
            ->values()
            ->all();

        // Pending KYC queue preview
        $pendingKycUsers = User::where('kyc_status', 'PENDING')
            ->latest()
            ->limit(5)
            ->get(['id', 'full_name', 'email', 'kyc_document_id', 'created_at'])
            ->map(fn ($u) => [
                'id' => (string) $u->id,
                'name' => $u->full_name,
                'email' => $u->email,
                'kycDocumentId' => $u->kyc_document_id,
                'createdAt' => $u->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        // Recent activity feed
        $recentRides = Ride::with('driver:id,full_name')->latest()->limit(4)->get()->map(fn ($r) => [
            'id' => "ride-{$r->id}",
            'type' => 'ride',
            'title' => "{$r->origin_name} → {$r->destination_name}",
            'actor' => $r->driver?->full_name ?? 'Driver',
            'status' => $r->status,
            'createdAt' => $r->created_at?->toIso8601String(),
        ]);

        $recentBookings = Booking::with(['passenger:id,full_name', 'ride:id,origin_name,destination_name'])->latest()->limit(4)->get()->map(fn ($b) => [
            'id' => "booking-{$b->id}",
            'type' => 'booking',
            'title' => $b->ride ? "{$b->ride->origin_name} → {$b->ride->destination_name}" : "Booking #{$b->id}",
            'actor' => $b->passenger?->full_name ?? 'Passenger',
            'status' => $b->status,
            'createdAt' => $b->created_at?->toIso8601String(),
        ]);

        $activity = $recentRides->concat($recentBookings)
            ->sortByDesc('createdAt')
            ->take(6)
            ->values()
            ->all();

        return [
            'kpis' => [
                'totalUsers' => $totalUsers,
                'pendingKycCount' => $pendingKycCount,
                'bannedUsersCount' => $bannedUsersCount,
                'activeRidesCount' => $activeRidesCount,
                'totalRidesCount' => $totalRidesCount,
                'confirmedBookingsCount' => $confirmedBookingsCount,
                'totalBookingsCount' => $totalBookingsCount,
                'waitingStandbyCount' => $waitingStandbyCount,
                'vehiclesCount' => $vehiclesCount,
                'grossFareVolume' => round($grossFareVolume, 2),
                'avgPlatformRating' => $avgPlatformRating,
            ],
            'trend' => $trend,
            'topRoutes' => $topRoutes,
            'pendingKycUsers' => $pendingKycUsers,
            'recentActivity' => $activity,
        ];
    }
}
