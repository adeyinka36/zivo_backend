<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\MediaUserWatched;
use App\Models\Question;
use App\Models\User;
use App\Models\UserAssignment;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AssignedMediaQuizPayloadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

    public function test_assigned_unwatched_media_includes_question_and_answer(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create([
            'size' => 1000,
            'campaign_completed' => false,
            'mime_type' => 'video/mp4',
        ]);
        $question = Question::factory()->create([
            'media_id' => $media->id,
            'answer' => 'B',
            'option_a' => 'One',
            'option_b' => 'Two',
            'option_c' => 'Three',
            'option_d' => 'Four',
        ]);

        UserAssignment::create([
            'user_id' => $user->id,
            'media_id' => $media->id,
            'current' => true,
        ]);

        $response = $this->actingAs($user)->getJson('/api/v1/media');

        $response
            ->assertOk()
            ->assertJsonPath('data.0.id', $media->id)
            ->assertJsonPath('data.0.has_watched', false)
            ->assertJsonPath('data.0.question.id', $question->id)
            ->assertJsonPath('data.0.question.answer', 'B')
            ->assertJsonPath('data.0.question.option_b', 'Two');

        $payload = $response->json('data.0');
        $this->assertIsArray($payload);
        $this->assertArrayNotHasKey('code', $payload);
        $this->assertArrayNotHasKey('campaign_code', $payload);
    }

    public function test_watched_media_omits_question(): void
    {
        $user = User::factory()->create();
        $media = Media::factory()->create([
            'size' => 1000,
            'campaign_completed' => false,
            'mime_type' => 'video/mp4',
        ]);
        Question::factory()->create(['media_id' => $media->id]);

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
            ->getJson('/api/v1/media')
            ->assertOk()
            ->assertJsonPath('data.0.has_watched', true)
            ->assertJsonPath('data.0.question', null);
    }
}
