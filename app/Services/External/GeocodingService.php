<?php

namespace App\Services\External;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Class GeocodingService
 *
 * Tanggung Jawab Arsitektur (Slide 09 & Slide 15):
 * 1. Layanan geocoding dan reverse geocoding berbasis OpenStreetMap (Nominatim).
 * 2. Mengubah nama fasilitas/pelabuhan menjadi koordinat geografis presisi (DECIMAL 10,7).
 * 3. Mematuhi kebijakan penggunaan tile dan nominatim (menyertakan User-Agent resmi).
 * 4. Graceful degradation: menangani kegagalan jaringan atau timeout tanpa menghentikan sistem.
 */
class GeocodingService
{
    /**
     * Convert address or port facility query into geographic coordinates.
     *
     * @param string $query
     * @return array|null
     */
    public function geocode(string $query): ?array
    {
        if (trim($query) === '') {
            return null;
        }

        $timeout = (int) config('services.geocoding.timeout', 5);
        $userAgent = (string) config('services.geocoding.user_agent', 'CargoTrace/1.0 (logistics-platform)');

        try {
            $response = Http::withHeaders(['User-Agent' => $userAgent])
                ->timeout($timeout)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if ($response->successful() && ! empty($response->json())) {
                $item = $response->json()[0];

                return [
                    'latitude' => (float) $item['lat'],
                    'longitude' => (float) $item['lon'],
                    'display_name' => $item['display_name'] ?? $query,
                    'attribution' => '© OpenStreetMap contributors',
                ];
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning('Geocoding service query failed (degraded gracefully)', [
                'query' => $query,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Convert geographic coordinates into a human-readable location address.
     *
     * @param float $latitude
     * @param float $longitude
     * @return array|null
     */
    public function reverseGeocode(float $latitude, float $longitude): ?array
    {
        $timeout = (int) config('services.geocoding.timeout', 5);
        $userAgent = (string) config('services.geocoding.user_agent', 'CargoTrace/1.0 (logistics-platform)');

        try {
            $response = Http::withHeaders(['User-Agent' => $userAgent])
                ->timeout($timeout)
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'lat' => $latitude,
                    'lon' => $longitude,
                    'format' => 'json',
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'display_name' => $data['display_name'] ?? 'Unknown Location',
                    'city' => $data['address']['city'] ?? ($data['address']['town'] ?? ($data['address']['county'] ?? null)),
                    'country' => $data['address']['country'] ?? null,
                    'country_code' => strtoupper($data['address']['country_code'] ?? ''),
                    'attribution' => '© OpenStreetMap contributors',
                ];
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning('Reverse geocoding service request failed (degraded gracefully)', [
                'lat' => $latitude,
                'lon' => $longitude,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
