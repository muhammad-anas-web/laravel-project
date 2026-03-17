<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use NotificationService; // Using the Facade
use App\Models\Notification;

class NotificationController extends Controller
{
    /**
     * Display a list of notifications for the authenticated user.
     */
    public function index()
    {
        $notifications = Auth::user()->notifications()->orderBy('CreatedAt', 'desc')->get();

        return view('notifications.index', compact('notifications'));
    }

    /**
     * Mark a specific notification as read.
     */
    public function markAsRead($id)
    {
        $notification = Notification::where('NotificationID', $id)
            ->where('UserID', Auth::id())
            ->firstOrFail();

        $notification->IsRead = 1;
        $notification->save();

        return redirect()->back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all notifications as read.
     */
    public function markAllAsRead()
    {
        Auth::user()->notifications()->update(['IsRead' => 1]);

        return redirect()->back()->with('success', 'All notifications marked as read.');
    }

    /**
     * Send a custom notification via AJAX (optional).
     */
    public function send(Request $request)
    {
        $validated = $request->validate([
            'userId' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'required|in:Order,Promotion,Alert,Message',
            'relatedId' => 'nullable|integer',
        ]);

        try {
            NotificationService::sendToUser(
                $validated['userId'],
                $validated['title'],
                $validated['message'],
                $validated['type'],
                $validated['relatedId'] ?? null
            );

            return response()->json(['success' => true, 'message' => 'Notification sent successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to send notification.'], 500);
        }
    }
}
