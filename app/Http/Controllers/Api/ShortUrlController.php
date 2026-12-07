<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShortUrlResource;
use App\Models\ShortUrl;
use App\Services\ShortUrlService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class ShortUrlController extends Controller
{
    public function __construct(public ShortUrlService $service) {}

    public function index(Request $request)
    {
        $urls = ShortUrl::where('user_id', $request->user()->id)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('id')
            ->paginate(10);

        return ShortUrlResource::collection($urls);
    }

    public function store(Request $request)
    {
        // Logic to create a new short URL
        // Validate the request and save the short URL
        $request->validate([
            'url' => 'required|url|max:2048',
            'code' => 'nullable|string|unique:short_urls,short',
            'expires_at' => 'nullable|date|after:now',
        ]);

        $expiresAt = now()->addDay();
        if ($request->has('expires_at')) {
            $expiration = $request->input('expires_at');
            $expiresAt = $expiration === null
                ? null
                : Carbon::parse($expiration)->setTimezone(config('app.timezone'));
        }

        if ($request->has('code')) {
            $shortCode = $request->input('code');
        } else {
            $shortCode = $this->service->generateCode(); // Generate a random short code
        }

        while (ShortUrl::where('short', $shortCode)->exists()) {
            $shortCode = $this->service->generateCode(); // Regenerate if the code already exists
        }

        ShortUrl::create([
            'url' => $request->url,
            'short' => $shortCode, // Generate a random short code
            'expires_at' => $expiresAt, // Set expiration date
            'user_id' => $request->user()->id,
        ]);

        return response()->json(['message' => 'Short URL Created successfully.'], 201);
    }

    public function destroy(ShortUrl $shortUrl)
    {
        Gate::authorize('delete-short-url', $shortUrl);

        $shortUrl->delete();

        return response()->json(['message' => 'Short URL deleted successfully.'], 200);
    }
}
