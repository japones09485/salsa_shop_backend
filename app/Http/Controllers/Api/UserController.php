<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicProfileResource;
use App\Http\Resources\UserReviewResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function publicProfile(User $user): PublicProfileResource
    {
        abort_unless($user->status === 'activo', 404);

        $user->loadCount(['reviews', 'wallPosts'])->load('store');

        return new PublicProfileResource($user);
    }

    public function publicReviews(User $user): AnonymousResourceCollection
    {
        abort_unless($user->status === 'activo', 404);

        $reviews = $user->reviews()->with('product')->latest()->paginate(10);

        return UserReviewResource::collection($reviews);
    }
}
