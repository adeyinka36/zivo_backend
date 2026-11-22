<?php

namespace App\Support;

use Throwable;

class UniqueConstraint
{
    public static function violated(Throwable $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'Duplicate entry')
            || str_contains($message, 'duplicate key')
            || str_contains($message, 'Unique violation')
            || str_contains($message, 'UNIQUE constraint failed');
    }
}
