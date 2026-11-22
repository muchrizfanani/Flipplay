<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddMediaToCollectionRequest;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class UserCollectionController extends Controller
{
    public function index(User $user): UserResource
    {
        return new UserResource($user->load('media'));
    }

    public function store(AddMediaToCollectionRequest $request, User $user): JsonResponse|UserResource
    {
        $mediaId = $request->validated('media_id');

        $attached = DB::transaction(function () use ($user, $mediaId): bool {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($lockedUser->media()->whereKey($mediaId)->exists()) {
                return false;
            }

            $lockedUser->media()->attach($mediaId);

            return true;
        });

        if (! $attached) {
            return response()->json([
                'message' => 'Media is already in this user collection.',
            ], 409);
        }

        return (new UserResource($user->load('media')))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(User $user, Media $media): JsonResponse
    {
        $removed = DB::transaction(function () use ($user, $media): bool {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if (! $lockedUser->media()->whereKey($media->getKey())->exists()) {
                return false;
            }

            $lockedUser->media()->detach($media->getKey());

            return true;
        });

        if (! $removed) {
            return response()->json([
                'message' => 'Media is not in this user collection.',
            ], 404);
        }

        return response()->json([], 204);
    }
}
