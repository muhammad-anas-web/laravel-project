<?php

namespace App\Http\View\Composers;

use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class AdminLayoutComposer
{
    /**
     * Bind data to the view.
     *
     * @param  \Illuminate\View\View  $view
     * @return void
     */
    public function compose(View $view)
    {
        $user = Auth::user();

        if ($user) {
            // Fetch notifications for the authenticated user
            $notifications = $user->notifications()->orderBy('CreatedAt', 'desc')->get();

            // Count unread notifications
            $unreadCount = $notifications->where('IsRead', 0)->count();

            // Pass data to the view
            $view->with([
                'notifications' => $notifications,
                'unreadCount' => $unreadCount,
            ]);
        }
    }
}
