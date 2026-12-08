<?php

namespace App\Clients;

use Illuminate\Support\Facades\Http;

class GeminiAiClient
{
    public static function prompt(string $question, bool $useSearch = true): string
    {
        $payload = [
            'model' => 'gemini-3.5-flash-lite',
            'input' => $question,
            'store' => false,
        ];

        if ($useSearch) {
            $payload['tools'] = [['type' => 'google_search']];
            $payload['system_instruction'] = '遇到需要最新資訊的問題，請先用 Google Search 查證再回答。';
        }

        $response = Http::withHeaders([
            'x-goog-api-key' => config('app.google_gemini_api_key'),
        ])->post('https://generativelanguage.googleapis.com/v1beta/interactions', $payload);

        if (! $response->successful()) {
            return '';
        }

        $parts = [];
        foreach ($response->json('steps') ?? [] as $step) {
            if (($step['type'] ?? null) !== 'model_output') {
                continue;
            }

            foreach ($step['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'text') {
                    $parts[] = $content['text'] ?? '';
                }
            }
        }

        return implode('', $parts);
    }

    public static function summarizeText(string $text): string
    {
        return self::prompt("請在不改變意思的情況下，將以下文字精簡成 150 字以內。\n\n{$text}", useSearch: false);
    }

    public static function translate(string $text): string
    {
        $question = "請將以下文字翻譯成繁體中文，如果文字用的語言是中文則就翻譯成英文：但如果中文遇到的可能是簡體或繁體以外的例如粵語或地方方言的類型,請一樣翻譯成中文, 另外不用說明是從什麼語言翻譯到什麼語言，只要給我翻譯後的純文字結果就好\n\n{$text}";

        return self::prompt($question, useSearch: false);
    }
}
