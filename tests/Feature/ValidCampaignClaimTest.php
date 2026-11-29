<?php

namespace Tests\Feature;

use App\Jobs\AssignMediaToUsersJob;
use App\Models\CampaignCode;
use App\Models\Media;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ValidCampaignClaimTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        config(['services.media.target_views' => 2]);
    }

    public function test_valid_claim_excludes_claimed_expired_and_unassigned_codes(): void
    {
        $user = User::factory()->create();
        $liveMedia = $this->liveMedia();
        $expiredMedia = $this->liveMedia(['to_date' => now()->subDay()]);

        $valid = CampaignCode::create([
            'media_id' => $liveMedia->id,
            'user_id' => $user->id,
            'code' => 'VALID-1',
            'assigned_at' => now(),
        ]);

        CampaignCode::create([
            'media_id' => $liveMedia->id,
            'user_id' => $user->id,
            'code' => 'CLAIMED-1',
            'assigned_at' => now(),
            'claimed_at' => now(),
        ]);

        CampaignCode::create([
            'media_id' => $expiredMedia->id,
            'user_id' => $user->id,
            'code' => 'EXPIRED-1',
            'assigned_at' => now(),
        ]);

        CampaignCode::create([
            'media_id' => $liveMedia->id,
            'user_id' => null,
            'code' => 'FREE-1',
        ]);

        $this->assertTrue(CampaignCode::userHasValidClaim($liveMedia->id, $user->id));
        $this->assertSame([$user->id], CampaignCode::userIdsWithValidClaim($liveMedia->id));
        $this->assertFalse(CampaignCode::userHasValidClaim($expiredMedia->id, $user->id));
        $this->assertContains($valid->id, CampaignCode::query()->currentlyValid()->pluck('id'));
    }

    public function test_assignment_skips_users_with_a_valid_claim_for_that_media(): void
    {
        $holder = User::factory()->create(['active' => true]);
        $eligible = User::factory()->create(['active' => true]);
        $media = $this->liveMedia();

        CampaignCode::create([
            'media_id' => $media->id,
            'user_id' => $holder->id,
            'code' => 'HOLD-1',
            'assigned_at' => now(),
        ]);

        (new AssignMediaToUsersJob($media->id))->handle();

        $this->assertDatabaseMissing('user_assignments', [
            'user_id' => $holder->id,
            'media_id' => $media->id,
        ]);
        $this->assertDatabaseHas('user_assignments', [
            'user_id' => $eligible->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_quiz_does_not_award_a_second_code_when_user_has_a_valid_claim(): void
    {
        $user = User::factory()->create();
        $media = $this->liveMedia();
        $question = Question::factory()->create([
            'media_id' => $media->id,
            'answer' => 'A',
        ]);

        CampaignCode::create([
            'media_id' => $media->id,
            'user_id' => $user->id,
            'code' => 'EXISTING-1',
            'assigned_at' => now(),
        ]);

        $spare = CampaignCode::create([
            'media_id' => $media->id,
            'user_id' => null,
            'code' => 'SPARE-1',
        ]);

        $this->actingAs($user)
            ->postJson('/api/v1/quiz/result', [
                'media_id' => $media->id,
                'question_id' => $question->id,
                'answer' => 'A',
            ])
            ->assertOk()
            ->assertJsonPath('is_correct', true);

        $this->assertNull($spare->fresh()->user_id);
        $this->assertSame(1, CampaignCode::query()->where('media_id', $media->id)->where('user_id', $user->id)->count());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function liveMedia(array $overrides = []): Media
    {
        return Media::factory()->create(array_merge([
            'size' => 1000,
            'active' => true,
            'payment_status' => 'paid',
            'campaign_completed' => false,
            'mime_type' => 'video/mp4',
            'rounds' => 1,
            'rounds_completed' => 0,
            'from_date' => now()->subDay(),
            'to_date' => now()->addWeek(),
        ], $overrides));
    }
}
