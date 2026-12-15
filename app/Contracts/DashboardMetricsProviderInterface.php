<?php

namespace App\Contracts;

interface DashboardMetricsProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getMetrics(): array;
}
