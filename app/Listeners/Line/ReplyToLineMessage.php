<?php

namespace App\Listeners\Line;

use App\Clients\LineClient;
use App\Events\Line\MessageEvent;

class ReplyToLineMessage
{
    public function __construct(private readonly LineClient $lineClient) {}

    public function handle(MessageEvent $event): void
    {
        $message = trim(str_replace('／', '/', mb_strtolower($event->message)));
        $this->lineClient->sendMessage($event->replyToken, "你說的是：「{$message}」");
    }
}
