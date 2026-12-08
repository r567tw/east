<?php

namespace App\Listeners\Line;

use App\Clients\LineClient;
use App\Clients\NominatimClient;
use App\Events\Line\LocationEvent;

class QueryLocation
{
    public function __construct(private readonly LineClient $lineClient) {}

    /**
     * Handle the event.
     */
    public function handle(LocationEvent $event): void
    {
        $lat = $event->message['latitude'] ?? null;
        $lng = $event->message['longitude'] ?? null;
        if (! is_float($lat) || ! is_float($lng)) {
            $this->lineClient->sendMessage($event->replyToken, '無效的地理位置訊息');

            return;
        }

        $location = (new NominatimClient)->getLocationFromCoordinates($lat, $lng);
        if ($location === null) {
            $this->lineClient->sendMessage($event->replyToken, '無法取得地理位置資訊，請稍後再試');

            return;
        }

        $this->lineClient->sendMessage($event->replyToken, "您所在的位置是：{$location}");

    }
}
