<?php

namespace App\Clients;

use Illuminate\Support\Facades\Http;

class WeatherClient
{
    public function getWeather($locationName = '高雄市'): string|array
    {
        $weatherApiKey = config('app.cwb_api_key');
        $response = Http::get('https://opendata.cwa.gov.tw/api/v1/rest/datastore/F-C0032-001', [
            'Authorization' => $weatherApiKey,
            'format' => 'JSON',
            'locationName' => $locationName,
            'elementName' => 'Wx,PoP,CI',
        ]);
        $elements = $response->json('records.location.0.weatherElement');

        if (! $response->successful() || ! is_array($elements) || $elements === []) {
            return '天氣查詢失敗，請稍後再試。';
        }

        return [
            'weatherInfo' => $this->getWeatherElement('Wx', $elements),
            'comfortIndex' => $this->getWeatherElement('CI', $elements),
            'rainyProbability' => $this->getWeatherElement('PoP', $elements),
        ];
    }

    private function getWeatherElement(string $name, array $elements): string
    {
        foreach ($elements as $element) {
            if ($element['elementName'] === $name) {
                return $element['time'][0]['parameter']['parameterName'] ?? '';
            }
        }

        return '';
    }
}
