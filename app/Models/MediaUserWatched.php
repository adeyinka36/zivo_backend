<?php

namespace App\Models;

use App\Jobs\ProcessRoundCompletionJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MediaUserWatched extends Model
{
    protected $table = 'media_users_watched';

    protected $fillable = [
        'user_id',
        'media_id',
        'created_at',
    ];

    public $timestamps = false;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_at = now();
            $model->id = (string) Str::uuid();
        });

        static::created(function ($model) {
            Media::where('id', $model->media_id)->increment('view_count');

            $media = Media::find($model->media_id);
            if ($media && ! $media->campaign_completed && $media->isRoundComplete($media->getWatchCount())) {
                ProcessRoundCompletionJob::dispatch($media);
            }
        });
    }

    /**
     * Get the user that watched the media.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the media that was watched.
     */
    public function media()
    {
        return $this->belongsTo(Media::class);
    }
}
