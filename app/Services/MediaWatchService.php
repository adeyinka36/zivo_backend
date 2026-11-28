<?php

namespace App\Services;

use App\Models\MediaUserWatched;
use App\Models\UserAssignment;
use Illuminate\Support\Facades\Log;

class MediaWatchService
{
    public function recordIfAssigned(string $mediaId, string $userId): void
    {
        $hasAssignment = UserAssignment::query()
            ->where('user_id', $userId)
            ->where('media_id', $mediaId)
            ->where('current', true)
            ->exists();

        if (! $hasAssignment) {
            Log::warning('Watch attempt by unassigned user', [
                'user_id' => $userId,
                'media_id' => $mediaId,
            ]);

            return;
        }

        MediaUserWatched::firstOrCreate([
            'user_id' => $userId,
            'media_id' => $mediaId,
        ]);
    }
}
