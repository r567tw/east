<?php

namespace App\Clients;

use Illuminate\Support\Facades\Http;

class NominatimClient
{
    private const NOMINATIM_BASE_URL = 'https://nominatim.openstreetmap.org/reverse';

    public function getLocationFromCoordinates(float $lat, float $lng): ?string
    {
        $response = Http::withHeaders(
            ['User-Agent' => 'Custom User Agent']
        )->get(self::NOMINATIM_BASE_URL, [
            'lat' => $lat,
            'lon' => $lng,
            'format' => 'json',
            'zoom' => 10,
            'addressdetails' => 1,
        ]);

        if ($response->failed()) {
            return null;
        }

        $data = $response->json();

        return $data['address']['city'] ?? $data['address']['county'] ?? null;
    }
}
