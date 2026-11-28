<?php

namespace Tests\Feature;

use App\Models\CampaignCode;
use App\Models\Media;
use App\Models\MediaUserWatched;
use App\Models\User;
use App\Models\UserAssignment;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class DiscardRewardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_user_can_discard_unclaimed_reward_and_rewatch_if_still_assigned(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create([
            'size' => 1000,
            'view_count' => 3,
            'campaign_completed' => false,
            'mime_type' => 'video/mp4',
        ]);

        $code = CampaignCode::create([
            'media_id' => $media->id,
            'user_id' => $user->id,
            'code' => 'ZI-VO-ABC123',
            'assigned_at' => now(),
        ]);

        UserAssignment::create([
            'user_id' => $user->id,
            'media_id' => $media->id,
            'current' => true,
        ]);

        MediaUserWatched::create([
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/v1/user/rewards/{$code->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $code->refresh();
        $this->assertNull($code->user_id);
        $this->assertNull($code->assigned_at);

        $this->assertDatabaseMissing('media_users_watched', [
            'user_id' => $user->id,
            'media_id' => $media->id,
        ]);

        $this->assertDatabaseHas('user_assignments', [
            'user_id' => $user->id,
            'media_id' => $media->id,
            'current' => true,
        ]);

        $this->assertSame(3, $media->fresh()->view_count);
    }

    public function test_claimed_reward_cannot_be_discarded(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create(['size' => 1000]);
        $code = CampaignCode::create([
            'media_id' => $media->id,
            'user_id' => $user->id,
            'code' => 'ZI-VO-CLAIM1',
            'assigned_at' => now(),
            'claimed_at' => now(),
        ]);

        $this->actingAs($user)
            ->deleteJson("/api/v1/user/rewards/{$code->id}")
            ->assertStatus(409);

        $this->assertSame($user->id, $code->fresh()->user_id);
    }

    public function test_user_cannot_discard_another_users_reward(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $media = Media::factory()->create(['size' => 1000]);
        $code = CampaignCode::create([
            'id' => (string) Str::uuid(),
            'media_id' => $media->id,
            'user_id' => $owner->id,
            'code' => 'ZI-VO-OTHER1',
            'assigned_at' => now(),
        ]);

        $this->actingAs($other)
            ->deleteJson("/api/v1/user/rewards/{$code->id}")
            ->assertNotFound();

        $this->assertSame($owner->id, $code->fresh()->user_id);
    }
}
