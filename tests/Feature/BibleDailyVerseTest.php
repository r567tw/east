<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BibleDailyVerseTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_bible_daily_verse_cache_valid_response(): void
    {
        $this->withoutMiddleware();

        Cache::shouldReceive('has')
            ->with('bible_daily_verse')
            ->andReturn(true);

        Cache::shouldReceive('get')
            ->with('bible_daily_verse')
            ->andReturn("撒母耳記上 第11章4節 使者到了掃羅住的基比亞，將這話說給百姓聽，百姓就都放聲而哭。");

        $response = $this->get('/api/bible-daily-verse');
        $response->assertStatus(200);
    }

    public function test_bible_daily_verse_cache_invalid_response(): void
    {
        $this->withoutMiddleware();

        Cache::shouldReceive('has')
            ->with('bible_daily_verse')
            ->andReturn(false);

        Http::fake([
            '*' => Http::response(file_get_contents(__DIR__.'/../Stubs/bible_daily_verse_response.html'), 200),
        ]);

        $response = $this->get('/api/bible-daily-verse');
        $response->assertStatus(200);
    }
}
