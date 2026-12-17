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
    public function store(Request $request, Media $media, NotInterestedService $notInterested): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return ErrorResponse::make('Unauthorized. User authentication required.', 401);
        }

        $notInterested->decline($user, $media);

        return SuccessResponse::make('You will not see this post again.');
    }
}
