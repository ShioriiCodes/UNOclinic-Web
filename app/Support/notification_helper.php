<?php

use App\Models\Notification;

if (! function_exists('createNotification')) {
    function createNotification(
        int $userId,
        string $title,
        ?string $message = null,
        ?string $link = null,
        ?string $type = null
    ): Notification {
        return Notification::query()->create([
            'user_id' => $userId,
            'title'   => $title,
            'message' => $message ?? '',
            'type'    => $type,
            'link'    => $link,
            'is_read' => false,
        ]);
    }
}
