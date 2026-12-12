<?php

namespace App\Services;

use App\Models\ShortUrl;
use App\Models\User;
use App\Repositories\ShortUrlRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShortUrlService
{
    public function __construct(private readonly ShortUrlRepository $shortUrls) {}

    public function paginateActiveForUser(User $user): LengthAwarePaginator
    {
        return $this->shortUrls->paginateActiveForUser($user);
    }

    public function create(User $user, array $attributes): ShortUrl
    {
        $expiresAt = now()->addDay();
        if (array_key_exists('expires_at', $attributes)) {
            $expiresAt = $attributes['expires_at'] === null
                ? null
                : Carbon::parse($attributes['expires_at'])->setTimezone(config('app.timezone'));
        }

        $customCode = $attributes['code'] ?? null;

        while (true) {
            $code = $customCode ?? $this->generateCode();

            try {
                return $this->shortUrls->createForUser($user, [
                    'url' => $attributes['url'],
                    'title' => $attributes['title'] ?? null,
                    'short' => $code,
                    'expires_at' => $expiresAt,
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                if (! $this->shortUrls->codeExists($code)) {
                    throw $exception;
                }

                if ($customCode !== null) {
                    throw ValidationException::withMessages([
                        'code' => __('validation.unique', ['attribute' => 'code']),
                    ]);
                }
            }
        }
    }

    public function delete(ShortUrl $shortUrl): void
    {
        $this->shortUrls->delete($shortUrl);
    }

    public function generateCode(): string
    {
        return Str::random(8);
    }
}
