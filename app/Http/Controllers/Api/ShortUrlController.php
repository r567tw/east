<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShortUrlRequest;
use App\Http\Requests\UpdateShortUrlRequest;
use App\Http\Resources\ShortUrlResource;
use App\Models\ShortUrl;
use App\Services\ShortUrlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ShortUrlController extends Controller
{
    public function __construct(private readonly ShortUrlService $service) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return ShortUrlResource::collection($this->service->paginateActiveForUser($request->user()));
    }

    public function bookmarks(Request $request): AnonymousResourceCollection
    {
        return ShortUrlResource::collection($this->service->paginateActiveForUser($request->user(), titledOnly: true));
    }

    public function store(StoreShortUrlRequest $request): JsonResponse
    {
        $this->service->create($request->user(), $request->validated());

        return response()->json(['message' => 'Short URL Created successfully.'], 201);
    }

    public function update(UpdateShortUrlRequest $request, ShortUrl $shortUrl): ShortUrlResource
    {
        return new ShortUrlResource($this->service->update($shortUrl, $request->validated()));
    }

    public function destroy(ShortUrl $shortUrl): JsonResponse
    {
        Gate::authorize('delete-short-url', $shortUrl);

        $this->service->delete($shortUrl);

        return response()->json(['message' => 'Short URL deleted successfully.'], 200);
    }
}
