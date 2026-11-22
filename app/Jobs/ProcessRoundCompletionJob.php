<?php

namespace App\Jobs;

use App\Models\Media;
use App\Models\MediaUserWatched;
use App\Models\UserAssignment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessRoundCompletionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 60, 120];

    public function __construct(
        private readonly Media $media
    ) {}

    public function handle(): void
    {
        DB::transaction(function () {
            $media = Media::whereKey($this->media->id)->lockForUpdate()->first();

            if ($media === null) {
                return;
            }

            if (! $media->isRoundComplete($media->getWatchCount()) || $media->campaign_completed) {
                return;
            }

            $media->incrementRound();
            MediaUserWatched::where('media_id', $media->id)->delete();
            UserAssignment::where('media_id', $media->id)->delete();

            if ($media->isCampaignComplete()) {
                if (! $media->target_reached_at) {
                    $media->update(['target_reached_at' => now()->utc()]);
                    $this->notifyCreator($media, 'target_reached');
                }

                $media->completeCampaign();
                $this->notifyCreator($media, 'completed');

                return;
            }

            AssignMediaToUsersJob::dispatch($media->id)->afterCommit();
        });
    }

    private function notifyCreator(Media $media, string $reason): void
    {
        if (! $media->creator_id) {
            return;
        }

        SendCampaignCompletionEmailJob::dispatch($media->creator_id, $media->id, $reason)->afterCommit();
    }

    public function failed(Throwable $exception): void
    {
        Log::error('ProcessRoundCompletionJob failed', [
            'media_id' => $this->media->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
