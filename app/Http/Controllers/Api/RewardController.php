<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RewardAlreadyClaimedException;
use App\Http\Controllers\Controller;
use App\Http\Resources\RewardResource;
use App\Models\CampaignCode;
use App\Models\User;
use App\Services\RewardService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RewardController extends Controller
{
    public function __construct(
        private readonly RewardService $rewardService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(['error' => 'Unauthorized. User authentication required.'], 401);
        }

        $rewards = CampaignCode::query()
            ->where('user_id', $user->id)
            ->with(['media.creator'])
            ->orderByDesc('assigned_at')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'data' => RewardResource::collection($rewards)->resolve(),
        ]);
    }

    public function destroy(Request $request, CampaignCode $campaignCode): JsonResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json(['error' => 'Unauthorized. User authentication required.'], 401);
        }

        try {
            $this->rewardService->discard($campaignCode, $user);
        } catch (ModelNotFoundException) {
            return response()->json([
                'success' => false,
                'message' => 'Reward not found.',
            ], 404);
        } catch (RewardAlreadyClaimedException) {
            return response()->json([
                'success' => false,
                'message' => 'This reward has already been claimed and cannot be deleted.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reward deleted.',
        ]);
    }
}
