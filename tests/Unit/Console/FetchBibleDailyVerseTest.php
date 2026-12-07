<?php

namespace Tests\Unit\Console;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FetchBibleDailyVerseTest extends TestCase
{
    public function test_command_runs()
    {
        Http::fake([
            '*' => Http::response(file_get_contents(__DIR__.'/../../Stubs/bible_daily_verse_response.html'), 200),
        ]);
        $this->artisan('app:fetch-bible-daily-verse')
            ->assertExitCode(0);
    }
}
