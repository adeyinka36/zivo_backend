<?php

namespace App\Models;

use App\Jobs\SendCurrentMediaNotificationJob;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAssignment extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'user_id',
        'media_id',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::created(function (UserAssignment $assignment) {
            $user = $assignment->user;

            if ($user && $user->push_notifications) {
                SendCurrentMediaNotificationJob::dispatch(
                    $assignment->user_id,
                    $assignment->media_id,
                    'assigned'
                );
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
