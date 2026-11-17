<?php

namespace App\Services\External;

use App\Models\Shipment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Class WeatherService
 *
 * Tanggung Jawab Arsitektur (Slide 09 & Slide 15):
 * 1. Mengambil data cuaca maritim dan darat secara real-time menggunakan Laravel HTTP Client.
 * 2. Menggunakan Open-Meteo API yang andal, terbuka, dan bebas kuota kedaluwarsa.
 * 3. Menangani timeout, error response, dan koneksi terputus tanpa menyebabkan aplikasi crash (Graceful Degradation).
 * 4. Menyediakan disclaimer kepatuhan Slide 09: data cuaca hanya sebagai konteks lingkungan operasional,
 *    bukan klaim prediksi delay berbasis AI semu.
 */
class WeatherService
{
    /**
     * WMO Weather Interpretation Codes (WW).
     */
    protected const WMO_CODES = [
        0 => 'Clear sky',
        1 => 'Mainly clear',
        2 => 'Partly cloudy',
        3 => 'Overcast',
        45 => 'Foggy',
        48 => 'Depositing rime fog',
        51 => 'Light drizzle',
        53 => 'Moderate drizzle',
        55 => 'Dense drizzle',
        61 => 'Slight rain',
        63 => 'Moderate rain',
        65 => 'Heavy rain',
        71 => 'Slight snowfall',
        73 => 'Moderate snowfall',
        75 => 'Heavy snowfall',
        80 => 'Slight rain showers',
        81 => 'Moderate rain showers',
        82 => 'Violent rain showers',
        95 => 'Thunderstorm',
        96 => 'Thunderstorm with slight hail',
        99 => 'Thunderstorm with heavy hail',
    ];

    /**
     * Fetch weather metrics for specific geographic coordinates.
     *
     * @param float|null $latitude
     * @param float|null $longitude
     * @return array
     */
    public function getWeatherForCoordinates(?float $latitude, ?float $longitude): array
    {
        if ($latitude === null || $longitude === null) {
            return $this->fallbackResponse('Coordinates unavailable');
        }

        $timeout = (int) config('services.weather.timeout', 5);

        try {
            $response = Http::timeout($timeout)
                ->retry(2, 100)
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                ]);

            if ($response->successful()) {
                $current = $response->json('current') ?? [];
                $weatherCode = $current['weather_code'] ?? 0;
                $condition = self::WMO_CODES[$weatherCode] ?? 'Normal Conditions';
                $windSpeed = (float) ($current['wind_speed_10m'] ?? 0.0);

                $isSevere = in_array($weatherCode, [65, 82, 95, 96, 99], true) || $windSpeed > 50.0;

                return [
                    'status' => 'available',
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'temperature_celsius' => (float) ($current['temperature_2m'] ?? 0.0),
                    'humidity_percent' => (int) ($current['relative_humidity_2m'] ?? 0),
                    'wind_speed_kmh' => $windSpeed,
                    'weather_code' => $weatherCode,
                    'condition' => $condition,
                    'is_severe_weather' => $isSevere,
                    'disclaimer' => 'Weather data provides environmental context only; not an AI delay prediction (Slide 09).',
                    'provider' => 'Open-Meteo Global Weather Service',
                    'retrieved_at' => now()->toISOString(),
                ];
            }

            Log::warning('Weather API returned non-success response', [
                'status' => $response->status(),
                'lat' => $latitude,
                'lon' => $longitude,
            ]);

            return $this->fallbackResponse('Service returned status: ' . $response->status());
        } catch (\Throwable $e) {
            Log::warning('Weather API request failed (degraded gracefully)', [
                'error' => $e->getMessage(),
                'lat' => $latitude,
                'lon' => $longitude,
            ]);

            return $this->fallbackResponse('Weather data service temporarily unreachable');
        }
    }

    /**
     * Get weather reports for current shipment location and destination facility.
     *
     * @param Shipment $shipment
     * @return array
     */
    public function getWeatherForShipment(Shipment $shipment): array
    {
        $latestEvent = $shipment->trackingEvents()->orderBy('event_time', 'desc')->first();

        $currentLat = $latestEvent?->latitude ?? $shipment->origin?->latitude;
        $currentLon = $latestEvent?->longitude ?? $shipment->origin?->longitude;
        $currentPlace = $latestEvent?->location_name ?? ($shipment->origin?->name ?? 'Origin Facility');

        $destLat = $shipment->destination?->latitude;
        $destLon = $shipment->destination?->longitude;
        $destPlace = $shipment->destination?->name ?? 'Destination Facility';

        return [
            'current_location' => array_merge(
                $this->getWeatherForCoordinates($currentLat, $currentLon),
                ['location_name' => $currentPlace]
            ),
            'destination_location' => array_merge(
                $this->getWeatherForCoordinates($destLat, $destLon),
                ['location_name' => $destPlace]
            ),
        ];
    }

    /**
     * Graceful fallback response when API fails, times out, or has missing coordinates.
     */
    protected function fallbackResponse(string $reason): array
    {
        return [
            'status' => 'unavailable',
            'temperature_celsius' => null,
            'humidity_percent' => null,
            'wind_speed_kmh' => null,
            'weather_code' => null,
            'condition' => 'Weather info unavailable',
            'is_severe_weather' => false,
            'reason' => $reason,
            'disclaimer' => 'Weather data provides environmental context only; not an AI delay prediction (Slide 09).',
            'provider' => 'Open-Meteo (Offline Fallback)',
            'retrieved_at' => now()->toISOString(),
        ];
    }
}
