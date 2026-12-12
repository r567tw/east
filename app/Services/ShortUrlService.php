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

    public function paginateActiveForUser(User $user, bool $titledOnly = false): LengthAwarePaginator
    {
        return $this->shortUrls->paginateActiveForUser($user, $titledOnly);
    }

    public function create(User $user, array $attributes): ShortUrl
    {
        $expiresAt = now()->addDay();
        if (array_key_exists('expires_at', $attributes)) {
            $expiresAt = $this->normalizeExpiration($attributes['expires_at']);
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

    public function update(ShortUrl $shortUrl, array $attributes): ShortUrl
    {
        if (array_key_exists('expires_at', $attributes)) {
            $attributes['expires_at'] = $this->normalizeExpiration($attributes['expires_at']);
        }

        $this->shortUrls->update($shortUrl, $attributes);

        return $shortUrl;
    }

    private function normalizeExpiration(?string $expiresAt): ?Carbon
    {
        return $expiresAt === null
            ? null
            : Carbon::parse($expiresAt)->setTimezone(config('app.timezone'));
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
