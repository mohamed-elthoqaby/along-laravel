<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RouteProxyController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $originLat = (float) $request->query('originLat');
        $originLng = (float) $request->query('originLng');
        $destLat = (float) $request->query('destLat');
        $destLng = (float) $request->query('destLng');

        if (! $request->filled('originLat') || ! $request->filled('originLng') || ! $request->filled('destLat') || ! $request->filled('destLng')) {
            return response()->json(['error' => 'Valid originLat, originLng, destLat, destLng are required'], 400);
        }

        $cacheKey = sprintf('osrm:%0.4f,%0.4f->%0.4f,%0.4f', $originLat, $originLng, $destLat, $destLng);
        $cached = Cache::get($cacheKey);
        if ($cached) {
            return response()->json($cached);
        }

        $fallbackDistance = round($this->haversineKm($originLat, $originLng, $destLat, $destLng), 1);
        $fallback = [
            'coordinates' => [
                [$originLng, $originLat],
                [$destLng, $destLat],
            ],
            'distanceKm' => $fallbackDistance,
            'durationMin' => max(5, (int) round(($fallbackDistance / 65) * 60)),
        ];

        try {
            $url = "https://router.project-osrm.org/route/v1/driving/{$originLng},{$originLat};{$destLng},{$destLat}?overview=full&geometries=geojson";
            $res = Http::timeout(4)->acceptJson()->get($url);

            if (! $res->ok()) {
                return response()->json($fallback);
            }

            $route = $res->json('routes.0');
            $coords = $route['geometry']['coordinates'] ?? null;

            if (! is_array($coords) || count($coords) < 2) {
                return response()->json($fallback);
            }

            $result = [
                'coordinates' => $coords,
                'distanceKm' => round(($route['distance'] ?? 0) / 1000, 1),
                'durationMin' => max(1, (int) round(($route['duration'] ?? 0) / 60)),
            ];

            Cache::put($cacheKey, $result, now()->addHours(6));

            return response()->json($result);
        } catch (\Throwable) {
            return response()->json($fallback);
        }
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
