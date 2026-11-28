<?php

namespace App\Jobs;

use App\Services\MediaWatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class MarkMediaWatchedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        private readonly string $mediaId,
        private readonly string $userId
    ) {}

    public function handle(MediaWatchService $mediaWatchService): void
    {
        $mediaWatchService->recordIfAssigned($this->mediaId, $this->userId);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('MarkMediaWatchedJob failed', [
            'media_id' => $this->mediaId,
            'user_id' => $this->userId,
            'error' => $exception->getMessage(),
        ]);
    }
}
