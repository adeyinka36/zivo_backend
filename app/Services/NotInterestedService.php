<?php

namespace App\Services;

use App\Jobs\AssignMediaToUsersJob;
use App\Models\Media;
use App\Models\User;
use App\Models\UserAssignment;
use App\Models\UserNotInterested;
use Illuminate\Support\Facades\DB;

class NotInterestedService
{
    public function decline(User $user, Media $media): void
    {
        DB::transaction(function () use ($user, $media) {
            UserNotInterested::query()->firstOrCreate([
                'user_id' => $user->id,
                'media_id' => $media->id,
            ]);

            UserAssignment::query()
                ->where('user_id', $user->id)
                ->where('media_id', $media->id)
                ->delete();
        });

        AssignMediaToUsersJob::dispatch($media->id);
    }
}
