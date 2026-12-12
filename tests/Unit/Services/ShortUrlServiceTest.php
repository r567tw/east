<?php

namespace Tests\Unit\Services;

use App\Services\ShortUrlService;
use PHPUnit\Framework\TestCase;

class ShortUrlServiceTest extends TestCase
{
    public function test_generate_code_returns_eight_alphanumeric_characters()
    {
        $service = new ShortUrlService;
        $code = $service->generateCode();
        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9]{8}\z/', $code);
    }
}
