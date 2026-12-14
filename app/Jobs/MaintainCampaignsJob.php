<?php

namespace App\Jobs;

use App\Models\Campaign;
use App\Models\Media;
use App\Models\UserAssignment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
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
        $this->releaseUnwatchedAssignments();
        $this->fillLiveCampaigns();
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

    private function releaseUnwatchedAssignments(): void
    {
        $cutoff = now()->subHours(self::ASSIGNMENT_WINDOW_HOURS);

        $stale = UserAssignment::query()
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
            ->whereNotNull('audience_size')
            ->where('audience_size', '>', 0)
            ->whereColumn('view_count', '<', 'audience_size')
            ->whereRaw(
                '(select count(*) from user_assignments where user_assignments.media_id = media.id) < media.audience_size'
            )
            ->each(fn (Media $media) => AssignMediaToUsersJob::dispatch($media->id));
    }

    public function failed(Throwable $exception): void
    {
        Log::error('MaintainCampaignsJob failed', [
            'error' => $exception->getMessage(),
        ]);
    }
}
