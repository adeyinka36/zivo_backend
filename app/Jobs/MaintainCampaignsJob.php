<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Media;
use App\Models\UserAssignment;
use App\Support\UniqueConstraint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MaintainCampaignsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const ASSIGNMENT_WINDOW_HOURS = 6;

    public int $tries = 3;

    public function handle(): void
    {
        $this->activateOpenedWindows();
        $this->releaseStaleCurrentAssignments();
        $this->fillLiveCampaigns();
        $this->giveCurrentAssignmentToWaitingUsers();
        $this->processFullRounds();
    }

    private function activateOpenedWindows(): void
    {
        $now = now()->utc();

        $media = Media::query()
            ->where('campaign_completed', false)
            ->where('payment_status', 'paid')
            ->where('mime_type', '!=', 'pending')
            ->where('active', false)
            ->whereNotNull('from_date')
            ->whereNotNull('to_date')
            ->where('from_date', '<=', $now)
            ->where('to_date', '>=', $now)
            ->get();

        foreach ($media as $item) {
            $item->update(['active' => true]);
            Campaign::where('media_id', $item->id)->update(['active' => true]);
            AssignMediaToUsersJob::dispatch($item->id);
        }
    }

    private function releaseStaleCurrentAssignments(): void
    {
        $cutoff = now()->subHours(self::ASSIGNMENT_WINDOW_HOURS);

        $stale = UserAssignment::query()
            ->where('current', true)
            ->where('created_at', '<', $cutoff)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('media_users_watched')
                    ->whereColumn('media_users_watched.user_id', 'user_assignments.user_id')
                    ->whereColumn('media_users_watched.media_id', 'user_assignments.media_id');
            })
            ->get();

        if ($stale->isEmpty()) {
            return;
        }

        UserAssignment::whereIn('id', $stale->pluck('id'))->delete();
    }

    private function fillLiveCampaigns(): void
    {
        $now = now()->utc();

        Media::query()
            ->where('campaign_completed', false)
            ->where('payment_status', 'paid')
            ->where('active', true)
            ->where('mime_type', '!=', 'pending')
            ->whereNotNull('from_date')
            ->whereNotNull('to_date')
            ->where('from_date', '<=', $now)
            ->where('to_date', '>=', $now)
            ->whereColumn('rounds_completed', '<', 'rounds')
            ->each(fn (Media $media) => AssignMediaToUsersJob::dispatch($media->id));
    }

    private function giveCurrentAssignmentToWaitingUsers(): void
    {
        $waitingUserIds = UserAssignment::query()
            ->select('user_id')
            ->distinct()
            ->whereNotIn('user_id', UserAssignment::query()->select('user_id')->where('current', true))
            ->pluck('user_id');

        foreach ($waitingUserIds as $userId) {
            $assignment = UserAssignment::query()
                ->where('user_id', $userId)
                ->inRandomOrder()
                ->first();

            if ($assignment === null) {
                continue;
            }

            try {
                $assignment->update(['current' => true]);
            } catch (QueryException $exception) {
                if (! UniqueConstraint::violated($exception)) {
                    throw $exception;
                }
            }
        }
    }

    private function processFullRounds(): void
    {
        $targetViews = (int) config('services.media.target_views', 10);

        Media::query()
            ->where('campaign_completed', false)
            ->whereColumn('rounds_completed', '<', 'rounds')
            ->whereRaw('(
                SELECT COUNT(*)
                FROM media_users_watched
                WHERE media_users_watched.media_id = media.id
            ) = ?', [$targetViews])
            ->get()
            ->each(function (Media $media) {
                if ($media->isRoundComplete($media->getWatchCount())) {
                    ProcessRoundCompletionJob::dispatch($media);
                }
            });
    }

    public function failed(Throwable $exception): void
    {
        Log::error('MaintainCampaignsJob failed', [
            'error' => $exception->getMessage(),
        ]);
    }
}
