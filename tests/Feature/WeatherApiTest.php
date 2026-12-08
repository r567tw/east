<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WeatherApiTest extends TestCase
{
    public function test_weather_returns_the_requested_city_and_forecast(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'opendata.cwa.gov.tw/*' => Http::response(file_get_contents(__DIR__.'/../Stubs/weather_response.json')),
        ]);

        $this->getJson(route('weather.info', ['name' => '臺北市']))
            ->assertOk()
            ->assertExactJson(['result' => [
                'location' => '臺北市',
                'weatherInfo' => '晴',
                'comfortIndex' => '舒適',
                'rainyProbability' => '10%',
            ]]);

        Http::assertSent(fn ($request) => $request['locationName'] === '臺北市');
    }

    #[DataProvider('unavailableForecasts')]
    public function test_weather_returns_an_error_when_the_forecast_is_unavailable(array $body, int $status): void
    {
        Http::preventStrayRequests();
        Http::fake(['opendata.cwa.gov.tw/*' => Http::response($body, $status)]);

        $this->getJson(route('weather.info', ['name' => '高雄市']))
            ->assertInternalServerError()
            ->assertExactJson(['error' => '無法取得天氣資訊']);
    }

    public static function unavailableForecasts(): array
    {
        return [
            'upstream error' => [[], 503],
            'no matching city' => [['records' => ['location' => []]], 200],
        ];
    }

    public function test_weather_requires_a_city_in_the_path(): void
    {
        Http::preventStrayRequests();

        $this->getJson('/api/weather')->assertNotFound();
    }
}
