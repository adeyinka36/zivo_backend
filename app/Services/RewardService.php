<?php

namespace App\Services;

use App\Exceptions\RewardAlreadyClaimedException;
use App\Models\CampaignCode;
use App\Models\Media;
use App\Models\MediaUserWatched;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class RewardService
{
    public function discard(CampaignCode $campaignCode, User $user): void
    {
        DB::transaction(function () use ($campaignCode, $user): void {
            $code = CampaignCode::query()
                ->whereKey($campaignCode->id)
                ->lockForUpdate()
                ->first();

            if ($code === null || $code->user_id !== $user->id) {
                throw new ModelNotFoundException();
            }

            if ($code->claimed_at !== null) {
                throw new RewardAlreadyClaimedException('This reward has already been claimed.');
            }

            $watchDeleted = MediaUserWatched::query()
                ->where('user_id', $user->id)
                ->where('media_id', $code->media_id)
                ->delete();

            if ($watchDeleted > 0) {
                Media::query()
                    ->whereKey($code->media_id)
                    ->where('view_count', '>', 0)
                    ->decrement('view_count');
            }

            $code->update([
                'user_id' => null,
                'assigned_at' => null,
            ]);
        });
    }
}
