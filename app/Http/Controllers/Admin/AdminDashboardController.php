<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\DashboardMetricsProviderInterface;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly DashboardMetricsProviderInterface $metricsProvider,
    ) {}

    public function index(): Response
    {
        $metrics = $this->metricsProvider->getMetrics();

        return Inertia::render('Admin/Dashboard', [
            'metrics' => $metrics,
            'adminBadges' => [
                'pendingKyc' => $metrics['kpis']['pendingKycCount'],
                'activeRides' => $metrics['kpis']['activeRidesCount'],
            ],
        ]);
    }
}
