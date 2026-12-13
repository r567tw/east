<?php

namespace Tests\Unit\Helpers;

use App\Clients\AstroClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AstroClientTest extends TestCase
{
    public function test_get_astro(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://astro.click108.com.tw/daily_8.php?*' => Http::response(file_get_contents(__DIR__.'/../../Stubs/astro_response.html'), 200),
        ]);
        $service = new AstroClient;

        $result = $service->get(8);
        $this->assertStringContainsString('射手座運勢', $result);
    }
}
