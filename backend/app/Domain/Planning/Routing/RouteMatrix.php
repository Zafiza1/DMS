<?php

namespace App\Domain\Planning\Routing;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Road distance and driving time between every pair of points, from openrouteservice (free plan, truck profile).
 * Only coordinates leave the system: no name, address or request code. Without a key, or when the service fails,
 * the answer is null and the planning canvas falls back to its own estimate, so planning never waits for a map service.
 */
class RouteMatrix
{
    private const CACHE_DAYS = 30;

    private const FAILURE_PAUSE_SECONDS = 60;

    /**
     * @param  list<array{lat: float, lng: float}>  $points
     * @return array{km: list<list<float>>, minutes: list<list<float>>}|null
     */
    public function between(array $points): ?array
    {
        $key = (string) config('services.openrouteservice.key');
        if ($key === '') {
            return null;
        }
        $profile = (string) config('services.openrouteservice.profile');
        $locations = array_map(fn (array $p) => [round((float) $p['lng'], 5), round((float) $p['lat'], 5)], $points);
        $cacheKey = 'route-matrix:'.hash('sha256', $profile.json_encode($locations));
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }
        if (Cache::has('route-matrix:paused')) {
            return null;
        }

        $matrix = $this->fetch($key, $profile, $locations);
        if ($matrix === null) {
            Cache::put('route-matrix:paused', true, self::FAILURE_PAUSE_SECONDS); // do not make every planner wait for a service that is down

            return null;
        }
        Cache::put($cacheKey, $matrix, now()->addDays(self::CACHE_DAYS));

        return $matrix;
    }

    /**
     * @param  list<array{0: float, 1: float}>  $locations
     * @return array{km: list<list<float>>, minutes: list<list<float>>}|null
     */
    private function fetch(string $key, string $profile, array $locations): ?array
    {
        try {
            $response = Http::baseUrl((string) config('services.openrouteservice.url'))
                ->withHeaders(['Authorization' => $key])
                ->withoutRedirecting()->connectTimeout(3)->timeout(8)->acceptJson()
                ->post('/v2/matrix/'.rawurlencode($profile), ['locations' => $locations, 'metrics' => ['distance', 'duration'], 'units' => 'km']);
        } catch (Throwable $e) {
            Log::warning('Route service unreachable', ['error' => $e::class]);

            return null;
        }
        if (! $response->successful()) {
            Log::warning('Route service refused the request', ['status' => $response->status()]);

            return null;
        }
        $km = $this->table($response->json('distances'), count($locations), 1);
        $minutes = $this->table($response->json('durations'), count($locations), 60);

        return $km === null || $minutes === null ? null : ['km' => $km, 'minutes' => $minutes];
    }

    /**
     * A complete n × n table of numbers, or null: an unreachable pair makes the whole answer unusable for a route.
     *
     * @return list<list<float>>|null
     */
    private function table(mixed $rows, int $n, int $divisor): ?array
    {
        if (! is_array($rows) || count($rows) !== $n) {
            return null;
        }
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row) || count($row) !== $n || array_filter($row, fn ($v) => ! is_int($v) && ! is_float($v)) !== []) {
                return null;
            }
            $out[] = array_map(fn ($v) => round($v / $divisor, 2), array_values($row));
        }

        return $out;
    }
}
