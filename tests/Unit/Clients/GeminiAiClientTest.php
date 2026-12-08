<?php

namespace Tests\Unit\Helpers;

use App\Clients\GeminiAiClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiAiClientTest extends TestCase
{
    public function test_summarize_text_success()
    {
        Http::fake([
            '*' => Http::response([
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [['type' => 'text', 'text' => '精簡後內容']],
                ]],
            ], 200),
        ]);
        $result = GeminiAiClient::summarizeText('這是一段很長的文字');
        $this->assertEquals('精簡後內容', $result);
        Http::assertSent(fn ($request) => ! isset($request['tools']));
    }

    public function test_prompt_enables_search_and_reads_model_text()
    {
        config(['app.google_gemini_api_key' => 'test-key']);
        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/interactions' => Http::response([
                'steps' => [
                    ['type' => 'user_input', 'content' => [['type' => 'text', 'text' => '最新消息']]],
                    ['type' => 'google_search_result', 'result' => [['search_suggestions' => '<div>搜尋建議</div>']]],
                    [
                        'type' => 'model_output',
                        'content' => [
                            ['type' => 'text', 'text' => '最新'],
                            ['type' => 'text', 'text' => '結果'],
                        ],
                    ],
                ],
            ]),
        ]);

        $this->assertSame('最新結果', GeminiAiClient::prompt('最新消息'));
        Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-key')
            && $request['model'] === 'gemini-3.5-flash-lite'
            && $request['input'] === '最新消息'
            && $request['store'] === false
            && $request['tools'] === [['type' => 'google_search']]);
    }

    public function test_prompt_failed()
    {
        Http::fake([
            '*' => Http::response([], 500),
        ]);
        $result = GeminiAiClient::prompt('問題');
        $this->assertEquals('', $result);
    }

    public function test_translate_success()
    {
        Http::fake([
            '*' => Http::response([
                'steps' => [[
                    'type' => 'model_output',
                    'content' => [['type' => 'text', 'text' => '翻譯後內容']],
                ]],
            ], 200),
        ]);
        $result = GeminiAiClient::translate('hello');
        $this->assertEquals('翻譯後內容', $result);
        Http::assertSent(fn ($request) => ! isset($request['tools']));
    }
}
