<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ErrorResponse;
use App\Http\Responses\SuccessResponse;
use App\Models\Media;
use App\Models\User;
use App\Services\NotInterestedService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotInterestedController extends Controller
{
    public function store(Request $request, string $media, NotInterestedService $notInterested): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return ErrorResponse::make('Unauthorized. User authentication required.', 401);
        }

        $post = Media::query()->find($media);
        if ($post === null) {
            return ErrorResponse::make('Post not found.', 404);
        }

        $notInterested->decline($user, $post);

        return SuccessResponse::make('You will not see this post again.');
    }
}
