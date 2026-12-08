<?php

namespace Tests\Unit\Clients;

use App\Clients\WeatherClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherClientTest extends TestCase
{
    public function test_get_weather_successful_response()
    {
        Http::fake([
            'opendata.cwa.gov.tw/*' => Http::response(file_get_contents(__DIR__.'/../../Stubs/weather_response.json')),
        ]);

        $this->assertSame([
            'weatherInfo' => '晴',
            'comfortIndex' => '舒適',
            'rainyProbability' => '10',
        ], (new WeatherClient)->getWeather('高雄市'));
    }

    public function test_get_weather_failed_response()
    {
        Http::fake([
            '*' => Http::response([], 500),
        ]);
        $helper = new WeatherClient;
        $result = $helper->getWeather('高雄市');
        $this->assertStringContainsString('天氣查詢失敗', $result);
    }
}
