<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignCode extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'media_id',
        'user_id',
        'code',
        'assigned_at',
        'claimed_at',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'claimed_at' => 'datetime',
    ];

    public function scopeCurrentlyValid(Builder $query): Builder
    {
        return $query
            ->whereNotNull('user_id')
            ->whereNull('claimed_at')
            ->whereHas('media', function (Builder $media): void {
                $media->where(function (Builder $dates): void {
                    $dates->whereNull('to_date')
                        ->orWhere('to_date', '>=', now());
                });
            });
    }

    public static function userIdsWithValidClaim(string $mediaId): array
    {
        return static::query()
            ->currentlyValid()
            ->where('media_id', $mediaId)
            ->pluck('user_id')
            ->all();
    }

    public static function userHasValidClaim(string $mediaId, string $userId): bool
    {
        return static::query()
            ->currentlyValid()
            ->where('media_id', $mediaId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

