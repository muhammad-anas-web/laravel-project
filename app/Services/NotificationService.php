<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    /**
     * Send a notification to a specific user.
     *
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param string $type ('Order', 'Promotion', 'Alert', 'Message')
     * @param int|null $relatedId
     * @return Notification
     */
    public function sendToUser(int $userId, string $title, string $message, string $type, int $relatedId = null): Notification
    {
        // Validate NotificationType
        $allowedTypes = ['Order', 'Promotion', 'Alert', 'Message'];
        if (!in_array($type, $allowedTypes)) {
            throw new \InvalidArgumentException("Invalid Notification Type: {$type}");
        }

        // Ensure the user exists
        $user = User::findOrFail($userId);

        // Create the notification
        return Notification::create([
            'UserID' => $user->id,
            'Title' => $title,
            'Message' => $message,
            'IsRead' => 0,
            'NotificationType' => $type,
            'RelatedID' => $relatedId,
            'CreatedAt' => now(),
            'UpdatedAt' => now(),
        ]);
    }

    /**
     * Send a notification to all users.
     *
     * @param string $title
     * @param string $message
     * @param string $type ('Order', 'Promotion', 'Alert', 'Message')
     * @param int|null $relatedId
     * @return void
     */
    public function sendToAll(string $title, string $message, string $type, int $relatedId = null): void
    {
        // Validate NotificationType
        $allowedTypes = ['Order', 'Promotion', 'Alert', 'Message'];
        if (!in_array($type, $allowedTypes)) {
            throw new \InvalidArgumentException("Invalid Notification Type: {$type}");
        }

        // Retrieve all user IDs
        $userIds = User::pluck('id')->toArray();

        // Prepare notifications data
        $notifications = array_map(function ($userId) use ($title, $message, $type, $relatedId) {
            return [
                'UserID' => $userId,
                'Title' => $title,
                'Message' => $message,
                'IsRead' => 0,
                'NotificationType' => $type,
                'RelatedID' => $relatedId,
                'CreatedAt' => now(),
                'UpdatedAt' => now(),
            ];
        }, $userIds);

        // Insert notifications in bulk
        Notification::insert($notifications);
    }
}
