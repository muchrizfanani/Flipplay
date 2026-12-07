<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexMediaRequest;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadMediaPosterRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MediaController extends Controller
{
    public function index(IndexMediaRequest $request): AnonymousResourceCollection
    {
        $query = Media::query()->orderBy('title');
        $search = $request->validated('search');

        if (is_string($search) && $search !== '') {
            $query->where('title', 'like', '%'.$search.'%');
        }

        return MediaResource::collection($query->get());
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Media $media): MediaResource
    {
        return new MediaResource($media);
    }

    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return new MediaResource($media);
    }

    public function destroy(Media $media): Response
    {
        $posterPath = $media->poster_path;
        $media->delete();

        if ($posterPath !== null && ! Storage::disk('public')->delete($posterPath)) {
            throw new RuntimeException('The media poster could not be deleted.');
        }

        return response()->noContent();
    }

    public function uploadPoster(UploadMediaPosterRequest $request, Media $media): MediaResource
    {
        $posterPath = $request->file('poster')->store('media/posters', 'public');

        if (! is_string($posterPath)) {
            throw new RuntimeException('The media poster could not be stored.');
        }

        $previousPosterPath = $media->poster_path;
        $media->update(['poster_path' => $posterPath]);

        if ($previousPosterPath !== null && ! Storage::disk('public')->delete($previousPosterPath)) {
            throw new RuntimeException('The previous media poster could not be deleted.');
        }

        return new MediaResource($media);
    }
}
