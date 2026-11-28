<?php

namespace Tests\Feature;

use App\Jobs\MarkMediaWatchedJob;
use App\Models\Media;
use App\Models\User;
use App\Models\UserAssignment;
use App\Services\MediaWatchService;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MarkMediaWatchedJobTest extends TestCase
{
    public function test_watch_request_queues_job_without_waiting(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $media = Media::factory()->create([
            'size' => 1000,
            'campaign_completed' => false,
            'mime_type' => 'video/mp4',
        ]);

        $this->actingAs($user)
            ->postJson("/api/v1/media-watched/{$media->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        Queue::assertPushed(MarkMediaWatchedJob::class);
    }

    public function test_job_records_watch_only_when_currently_assigned(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $media = Media::factory()->create([
            'size' => 1000,
            'campaign_completed' => false,
            'mime_type' => 'video/mp4',
        ]);

        (new MarkMediaWatchedJob($media->id, $user->id))->handle(app(MediaWatchService::class));

        $this->assertDatabaseMissing('media_users_watched', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);

        UserAssignment::create([
            'user_id' => $user->id,
            'media_id' => $media->id,
            'current' => true,
        ]);

        (new MarkMediaWatchedJob($media->id, $user->id))->handle(app(MediaWatchService::class));

        $this->assertDatabaseHas('media_users_watched', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);
    }
}
