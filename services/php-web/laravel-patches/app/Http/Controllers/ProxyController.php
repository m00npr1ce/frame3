<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class ProxyController extends Controller
{
    private function base(): string {
        return getenv('RUST_BASE') ?: 'http://rust_iss:3000';
    }

    public function last()  { return $this->pipe('/last'); }

    public function trend() {
        // Попробуем отдать историю из локальной БД, чтобы фронт получил points
        $limit = (int) request()->query('limit', 240);
        $limit = max(2, min(1000, $limit));
        try {
            $rows = DB::table('iss_fetch_log')
                ->select(['fetched_at', 'payload'])
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            if ($rows->count() >= 2) {
                $points = [];
                foreach ($rows as $r) {
                    $p = is_string($r->payload) ? (json_decode($r->payload, true) ?: []) : ((array)$r->payload);
                    $points[] = [
                        'at'       => $r->fetched_at,
                        'lat'      => $p['latitude']  ?? null,
                        'lon'      => $p['longitude'] ?? null,
                        'altitude' => $p['altitude']  ?? null,
                        'velocity' => $p['velocity']  ?? null,
                    ];
                }
                // в порядке от старых к новым
                $points = array_reverse($points);
                $movement = false;
                $deltaKm = 0.0;
                if (count($points) >= 2 && isset($points[0]['lat'], $points[0]['lon'], $points[count($points)-1]['lat'], $points[count($points)-1]['lon'])) {
                    $deltaKm = $this->haversine(
                        (float)$points[0]['lat'], (float)$points[0]['lon'],
                        (float)$points[count($points)-1]['lat'], (float)$points[count($points)-1]['lon']
                    );
                    $movement = $deltaKm > 0.1;
                }
                return response()->json([
                    'points'   => $points,
                    'movement' => $movement,
                    'delta_km' => $deltaKm,
                    'count'    => count($points),
                    'source'   => 'db:iss_fetch_log',
                ]);
            }
        } catch (\Throwable $e) {
            // если БД недоступна — идём через rust
        }

        $q = request()->getQueryString();
        return $this->pipe('/iss/trend' . ($q ? '?' . $q : ''));
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0; // радиус Земли в км
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $r * $c;
    }

    private function pipe(string $path)
    {
        $url = $this->base() . $path;
        try {
            $ctx = stream_context_create([
                'http' => ['timeout' => 5, 'ignore_errors' => true],
            ]);
            $body = @file_get_contents($url, false, $ctx);
            if ($body === false || trim($body) === '') {
                $body = '{}';
            }
            json_decode($body);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $body = '{}';
            }
            return new Response($body, 200, ['Content-Type' => 'application/json']);
        } catch (\Throwable $e) {
            return new Response('{"error":"upstream"}', 200, ['Content-Type' => 'application/json']);
        }
    }
}
