<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UserController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::query()->with('media')->orderBy('id')->get());
    }

    public function show(Request $request, User $user): UserResource
    {
        if (! $request->user()->is($user)) {
            throw new HttpException(403, 'You may only view your own profile.');
        }

        return new UserResource($user->load('media'));
    }
}
