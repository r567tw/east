<?php

namespace App\Events\Line;

class LocationEvent
{
    public function __construct(
        public readonly string $replyToken,
        public readonly array $message,
    ) {}
}
