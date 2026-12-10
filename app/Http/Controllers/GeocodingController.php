<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class GeocodingController extends Controller
{
    public function search(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:3|max:200',
            'limit' => 'nullable|integer|min:1|max:10',
        ]);

        $q = trim($request->input('q'));
        $limit = $request->input('limit', 5);

        $key = 'geo_search_' . md5($q . '_' . $limit);

        $results = Cache::remember($key, 300, function () use ($q, $limit) {
            $headers = [
                'User-Agent' => config('app.name', 'MyStore') . ' Geocoding Client',
                'Accept' => 'application/json',
            ];

            $params = [
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'limit' => $limit,
                'q' => $q,
                // Prefer Philippine results. Nominatim applies `countrycodes`
                // as a country filter, so an empty first pass is retried
                // WITHOUT it — the endpoint still answers any query.
                'countrycodes' => 'ph',
            ];

            $response = Http::withHeaders($headers)->get('https://nominatim.openstreetmap.org/search', $params);

            if ($response->failed()) {
                abort(502, 'Geocoding service unavailable');
            }

            $rows = $response->json() ?: [];

            if (empty($rows)) {
                unset($params['countrycodes']);

                $response = Http::withHeaders($headers)->get('https://nominatim.openstreetmap.org/search', $params);

                if ($response->failed()) {
                    abort(502, 'Geocoding service unavailable');
                }

                $rows = $response->json() ?: [];
            }

            return $rows;
        });

        return response()->json($results);
    }

    public function reverse(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        $lat = $request->input('lat');
        $lon = $request->input('lon');

        $key = 'geo_reverse_' . md5($lat . '_' . $lon);

        $result = Cache::remember($key, 300, function () use ($lat, $lon) {
            $response = Http::withHeaders([
                'User-Agent' => config('app.name', 'MyStore') . ' Geocoding Client',
                'Accept' => 'application/json',
            ])->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'json',
                'lat' => $lat,
                'lon' => $lon,
            ]);

            if ($response->failed()) {
                abort(502, 'Geocoding service unavailable');
            }

            return $response->json();
        });

        return response()->json($result);
    }
}
