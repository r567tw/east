<?php

namespace App\Repositories;

use App\Models\ShortUrl;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ShortUrlRepository
{
    public function paginateActiveForUser(User $user, bool $titledOnly = false): LengthAwarePaginator
    {
        return ShortUrl::where('user_id', $user->id)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when($titledOnly, fn ($query) => $query->whereRaw("TRIM(title) <> ''"))
            ->latest('id')
            ->paginate(10);
    }

    public function codeExists(string $code): bool
    {
        return ShortUrl::where('short', $code)->exists();
    }

    public function createForUser(User $user, array $attributes): ShortUrl
    {
        return ShortUrl::create([...$attributes, 'user_id' => $user->id]);
    }

    public function update(ShortUrl $shortUrl, array $attributes): void
    {
        $shortUrl->update($attributes);
    }

    public function delete(ShortUrl $shortUrl): void
    {
        $shortUrl->delete();
    }
}
