<?php

namespace App\Http\Resources;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaListResource extends JsonResource
{
    private static $watchedMediaIds = null;
    private static $rewardMediaIds = null;
    private static $currentUser = null;

    public function toArray(Request $request): array
    {
        /** @var Media $this */
        $user = $request->user();
        
        if (self::$currentUser !== $user?->id) {
            self::$currentUser = $user?->id;
            self::$watchedMediaIds = $user ? 
                \App\Models\MediaUserWatched::where('user_id', $user->id)
                    ->pluck('media_id')
                    ->toArray() : [];
            self::$rewardMediaIds = $user ?
                \App\Models\CampaignCode::where('user_id', $user->id)
                    ->pluck('media_id')
                    ->toArray() : [];
        }

        $hasWatched = $user && in_array($this->id, self::$watchedMediaIds);
        $hasReward = $user && in_array($this->id, self::$rewardMediaIds);
        $question = $this->questionForUnwatchedViewer($hasWatched);

        return [
            'id' => $this->id,
            'media_type' => $this->media_type,
            'url' => $this->getFileUrl(),
            'offer' => $this->offer,
            'description' => $this->description,
            'created_at' => $this->created_at,
            'has_watched' => $hasWatched,
            'has_reward' => $hasReward,
            'thumbnail' => $this->getThumbnailUrl(),
            'uploader_id' => $this->creator_id,
            'uploader_username' => $this->whenLoaded('creator', fn() => $this->creator->business_name),
            'category_names' => $this->categoryNames(),
            'place_name' => $this->placeName(),
            'view_count' => $this->view_count,
            'question' => $question ? new QuestionResource($question) : null,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function categoryNames(): array
    {
        $creator = $this->relationLoaded('creator') ? $this->creator : null;
        if ($creator === null || ! $creator->relationLoaded('categories')) {
            return [];
        }

        return $creator->categories->pluck('name')->filter()->values()->all();
    }

    private function placeName(): ?string
    {
        if ($this->relationLoaded('locations') && $this->locations->isNotEmpty()) {
            $name = $this->locations->pluck('region_name')->filter()->first();

            return $name ? (string) $name : null;
        }

        $selections = $this->location_selections;
        if (! is_array($selections)) {
            return null;
        }

        foreach ($selections as $row) {
            if (is_array($row) && ($row['type'] ?? null) === 'city' && ! empty($row['identifier'])) {
                return (string) $row['identifier'];
            }
        }

        return null;
    }

    public function with(Request $request): array
    {
        return [
            'success' => true,
        ];
    }
}