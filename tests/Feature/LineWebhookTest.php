<?php

namespace Tests\Feature;

use App\Events\Line\MessageEvent;
use App\Services\LineWebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LineWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_controller_passes_the_webhook_events_to_the_service(): void
    {
        $events = [[
            'type' => 'message',
            'replyToken' => 'service-reply-token',
            'source' => ['userId' => 'U654321'],
            'message' => ['type' => 'text', 'text' => 'hello'],
        ]];

        $service = $this->mock(LineWebhookService::class);
        $service->shouldReceive('handle')->once()->with($events);

        $this->withoutMiddleware()
            ->postJson('/api/line/webhook', ['events' => $events])
            ->assertOk();
    }

    public function test_line_webhook_replies_to_a_normal_message_using_the_line_client(): void
    {
        $this->withoutMiddleware();
        Http::fake();
        config(['line.line_access_token' => 'test-access-token']);
        $dispatchedMessages = [];
        Event::listen(MessageEvent::class, function ($event) use (&$dispatchedMessages): void {
            $dispatchedMessages[] = $event;
        });

        $payload = [
            'events' => [[
                'type' => 'message',
                'replyToken' => 'reply456',
                'source' => ['userId' => 'U654321'],
                'message' => [
                    'type' => 'text',
                    'text' => '哈囉',
                ],
            ]],
        ];

        $response = $this->postJson('/api/line/webhook', $payload);
        $response->assertStatus(200);
        $this->assertCount(1, $dispatchedMessages);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.line.me/v2/bot/message/reply'
                && $request->hasHeader('Authorization')
                && $request->data()['replyToken'] === 'reply456'
                && $request->data()['messages'][0]['text'] === '你說的是：「哈囉」';
        });
    }

    #[DataProvider('airQualityCommands')]
    public function test_unlinked_user_can_check_air_quality(string $command): void
    {
        $this->expectsDatabaseQueryCount(0);
        Http::preventStrayRequests();
        Http::fake([
            'tw-air-status.r567tw.workers.dev*' => Http::response(['air' => '良好']),
            'api.line.me/v2/bot/message/reply' => Http::response(),
        ]);

        $this->postSignedCommand($command)->assertOk();

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://tw-air-status.r567tw.workers.dev')
            && $request['lat'] === '25.033' && $request['log'] === '121.5654');
        $this->assertCommandReply('空氣品質：良好');
    }

    public static function airQualityCommands(): array
    {
        return [
            'comma' => ['/空氣 25.0330,121.5654'],
            'space' => ['/空汙 25.0330 121.5654'],
            'long name' => ['/空氣品質 25.0330, 121.5654'],
            'English alias' => ['/AIR 25.0330,121.5654'],
        ];
    }

    public function test_unlinked_user_can_check_weather(): void
    {
        $this->expectsDatabaseQueryCount(0);
        Http::preventStrayRequests();
        Http::fake([
            'opendata.cwa.gov.tw/*' => Http::response(file_get_contents(__DIR__.'/../Stubs/weather_response.json')),
            'api.line.me/v2/bot/message/reply' => Http::response(),
        ]);

        $this->postSignedCommand('／天氣：臺北市')->assertOk();

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://opendata.cwa.gov.tw/')
            && $request['locationName'] === '臺北市');
        $this->assertCommandReply("天氣查詢結果：\n晴 \n舒適度:舒適\n降雨機率：10%");
    }

    public function test_weather_lookup_failure_is_sent_as_a_line_reply(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'opendata.cwa.gov.tw/*' => Http::response([], 503),
            'api.line.me/v2/bot/message/reply' => Http::response(),
        ]);

        $this->postSignedCommand('/天氣 高雄市')->assertOk();

        $this->assertCommandReply('天氣查詢結果：失敗');
    }

    #[DataProvider('locationLookupResponses')]
    public function test_line_webhook_replies_to_a_location_message(array $response, int $status, string $reply): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/reverse*' => Http::response($response, $status),
            'api.line.me/v2/bot/message/reply' => Http::response(),
        ]);

        $this->postSignedMessage([
            'type' => 'location',
            'latitude' => 25.033,
            'longitude' => 121.5654,
        ], 'location-reply-token')->assertOk();

        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $query);

            return $request->method() === 'GET'
                && str_starts_with($request->url(), 'https://nominatim.openstreetmap.org/reverse?')
                && ($query['lat'] ?? null) === '25.033'
                && ($query['lon'] ?? null) === '121.5654';
        });
        $this->assertLineReply($reply, 'location-reply-token');
    }

    public static function locationLookupResponses(): array
    {
        return [
            'city' => [['address' => ['city' => '臺北市']], 200, '您所在的位置是：臺北市'],
            'county' => [['address' => ['county' => '宜蘭縣']], 200, '您所在的位置是：宜蘭縣'],
            'no matching address' => [['address' => []], 200, '無法取得地理位置資訊，請稍後再試'],
            'lookup failure' => [[], 503, '無法取得地理位置資訊，請稍後再試'],
        ];
    }

    public function test_line_webhook_rejects_a_location_message_without_longitude(): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.line.me/v2/bot/message/reply' => Http::response()]);

        $this->postSignedMessage([
            'type' => 'location',
            'latitude' => 25.033,
        ], 'location-reply-token')->assertOk();

        Http::assertSentCount(1);
        $this->assertLineReply('無效的地理位置訊息', 'location-reply-token');
    }

    #[DataProvider('invalidCommandArguments')]
    public function test_invalid_arguments_return_usage_without_calling_a_provider(string $command, string $reply): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.line.me/v2/bot/message/reply' => Http::response()]);

        $this->postSignedCommand($command)->assertOk();

        Http::assertSentCount(1);
        $this->assertCommandReply($reply);
    }

    public static function invalidCommandArguments(): array
    {
        return [
            'missing city' => ['/天氣：', "請提供地點，例如：\n/天氣 高雄市\n"],
            'malformed coordinates' => ['/air .,121.5654', "請提供經緯度，例如：\n/空氣 25.0330,121.5654\n/空氣 25.0330 121.5654"],
        ];
    }

    private function postSignedCommand(string $command): TestResponse
    {
        return $this->postSignedMessage(['type' => 'text', 'text' => $command], 'command-reply-token');
    }

    private function postSignedMessage(array $message, string $replyToken): TestResponse
    {
        config([
            'line.line_access_token' => 'test-access-token',
            'line.line_channel_secret' => 'test-channel-secret',
        ]);
        $body = json_encode(['events' => [[
            'type' => 'message',
            'replyToken' => $replyToken,
            'source' => ['userId' => 'U_UNLINKED'],
            'message' => $message,
        ]]], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/line/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_LINE_SIGNATURE' => base64_encode(hash_hmac('sha256', $body, 'test-channel-secret', true)),
        ], $body);
    }

    private function assertCommandReply(string $text): void
    {
        $this->assertLineReply($text, 'command-reply-token');
    }

    private function assertLineReply(string $text, string $replyToken): void
    {
        Http::assertSent(fn ($request) => $request->url() === 'https://api.line.me/v2/bot/message/reply'
            && $request->data()['replyToken'] === $replyToken
            && $request->data()['messages'][0]['text'] === $text);
    }

    public function test_unknown_command_does_not_stop_later_events_in_the_batch(): void
    {
        $this->withoutMiddleware();
        Http::fake();
        config(['line.line_access_token' => 'test-access-token']);

        $response = $this->postJson('/api/line/webhook', [
            'events' => [
                [
                    'type' => 'message',
                    'replyToken' => 'unknown-command-reply-token',
                    'source' => ['userId' => 'U654321'],
                    'message' => ['type' => 'text', 'text' => '/unknown'],
                ],
                [
                    'type' => 'message',
                    'replyToken' => 'message-reply-token',
                    'source' => ['userId' => 'U654321'],
                    'message' => ['type' => 'text', 'text' => 'hello'],
                ],
            ],
        ]);

        $response->assertOk();
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->data()['replyToken'] === 'unknown-command-reply-token'
            && str_contains($request->data()['messages'][0]['text'], '未知指令'));
        Http::assertSent(fn ($request) => $request->data()['replyToken'] === 'message-reply-token');
    }
}
