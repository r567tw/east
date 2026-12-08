<?php

namespace App\Listeners\Line;

use App\Clients\AirQualityClient;
use App\Clients\AstroClient;
use App\Clients\GeminiAiClient;
use App\Clients\LineClient;
use App\Clients\WeatherClient;
use App\Events\Line\CommandEvent;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class ReplyToLineCommand
{
    public function __construct(private readonly LineClient $lineClient) {}

    public function handle(CommandEvent $event): void
    {
        $command = trim(str_replace('／', '/', mb_strtolower($event->command)));
        $user = $event->userId === null
            ? null
            : User::where('line_user_id', $event->userId)->first();

        $result = $this->processCommand(trim(mb_substr($command, 1)), $user);
        $this->lineClient->sendMessage($event->replyToken, $result);
    }

    private function processCommand(string $command, ?User $user): string
    {
        return match (true) {
            in_array($command, ['空氣', '空汙', '空氣品質', 'air'], true) => $this->processAirQualityCommand($command),
            str_starts_with($command, '天氣') => $this->processWeatherCommand($command, $user),
            $command === '位置' => $this->processLocationCommand($command, $user),
            str_starts_with($command, '運勢') => $this->processAstroCommand($command),
            str_starts_with($command, '精簡') => GeminiAiClient::summarizeText(str_replace('精簡', '', $command)) ?: '無法精簡該段文字。',
            str_starts_with($command, '翻譯') => GeminiAiClient::translate(str_replace('翻譯', '', $command)) ?: '無法翻譯該段文字。',
            default => match ($command) {
                'version' => 'Laravel Version: '.app()->version()."\nPHP Version: ".PHP_VERSION."\nReference: https://php.watch/versions",
                default => "未知指令：{$command}",
            },
        };
    }

    private function processLocationCommand(string $command, ?User $user): string
    {
        if ($user === null) {
            return '請先綁定 LINE 帳號。';
        }

        if (empty($user->location)) {
            return '請先設定你的位置。';
        }

        return match ($command) {
            '位置' => "你的經緯度: {$user->lat},{$user->lng}\n城市：{$user->location}",
            default => '未知指令：'.$command,
        };
    }

    private function processWeatherCommand(string $command): string
    {
        if (preg_match('/^天氣(?:[\s:：]*)(.+)$/iu', $command, $matches) === 1) {
            $location = trim($matches[1]);

            if ($location !== '') {
                $result = (new WeatherClient)->getWeather($location);

                if (is_array($result)){
                    return "天氣查詢結果：\n{$result['weatherInfo']} \n舒適度:{$result['comfortIndex']}\n降雨機率：{$result['rainyProbability']}%";
                } else {
                    return "天氣查詢結果：失敗";
                }
            }
        }

        return "請提供地點，例如：\n/天氣 高雄市\n";
    }

    private function processAirQualityCommand(string $command): string
    {
        if (preg_match('/^(?:空氣|空汙|空氣品質|air)\s+([+-]?(?:\d+(?:\.\d+)?|\.\d*))\s*,\s*([+-]?(?:\d+(?:\.\d+)?|\.\d*))$/iu', $command, $matches) === 1) {
            return AirQualityClient::getAirQuality((float) $matches[1], (float) $matches[2]);
        }

        return "請提供經緯度，例如：\n/空氣 25.0330,121.5654\n/空氣 25.0330 121.5654";
    }

    private function processAstroCommand(string $command): string
    {
        $astroName = trim(str_replace(['運勢:', '運勢'], '', $command)) ?: '射手座';
        $astroIndex = config('astro.chinese')[$astroName] ?? null;
        if ($astroIndex === null) {
            return "未知的星座名稱：{$astroName}。目前尚未支援";
        }

        return Cache::has("astro_{$astroIndex}")
            ? Cache::get("astro_{$astroIndex}")
            : (new AstroClient)->get($astroIndex);
    }
}
