<?php

namespace App\Providers;

use App\Actions\Admin\GetDashboardMetricsAction;
use App\Actions\Bookings\Responses\AcceptBookingHandler;
use App\Actions\Bookings\Responses\BookingResponseResolver;
use App\Actions\Bookings\Responses\CounterOfferBookingHandler;
use App\Actions\Bookings\Responses\RejectBookingHandler;
use App\Contracts\DashboardMetricsProviderInterface;
use App\Contracts\LuggageFitEvaluatorInterface;
use App\Contracts\RideSeatLockInterface;
use App\Contracts\SpatialSearchStrategyInterface;
use App\Contracts\StandbyPromoterInterface;
use App\Contracts\SystemMessageWriterInterface;
use App\Contracts\UnreadMessageCounterInterface;
use App\Services\Chat\SystemMessageWriter;
use App\Services\Chat\UnreadMessageCounter;
use App\Services\Luggage\StandardTrunkLuggageEvaluator;
use App\Services\Rides\EloquentRideSeatLock;
use App\Services\Rides\StandbyPromoterService;
use App\Services\Spatial\HaversineBoundingBoxStrategy;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AlongServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Spatial Search Strategy (OCP)
        $this->app->bind(SpatialSearchStrategyInterface::class, HaversineBoundingBoxStrategy::class);

        // Luggage Fit Evaluator (OCP)
        $this->app->bind(LuggageFitEvaluatorInterface::class, StandardTrunkLuggageEvaluator::class);

        // Segregated Ride & Standby Contracts (ISP + DIP)
        $this->app->bind(RideSeatLockInterface::class, EloquentRideSeatLock::class);
        $this->app->bind(StandbyPromoterInterface::class, StandbyPromoterService::class);

        // Segregated Chat Contracts (ISP + DIP)
        $this->app->bind(UnreadMessageCounterInterface::class, UnreadMessageCounter::class);
        $this->app->bind(SystemMessageWriterInterface::class, SystemMessageWriter::class);

        // Admin Dashboard Metrics Provider (DIP)
        $this->app->bind(DashboardMetricsProviderInterface::class, GetDashboardMetricsAction::class);

        // Extensible Booking Response Handlers Registry (OCP + DIP)
        $this->app->singleton(BookingResponseResolver::class, function ($app) {
            return new BookingResponseResolver([
                $app->make(AcceptBookingHandler::class),
                $app->make(CounterOfferBookingHandler::class),
                $app->make(RejectBookingHandler::class),
            ]);
        });
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
