<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $user
            ->notifications()
            ->whereNotIn('data->kind', [
                'comment_added',
                'comment_reply',
                'comment_removed_with_strike',
                'comment_removed_without_strike',
            ])
            ->latest('created_at')
            ->latest('id')
            ->paginate(20);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('notifications.index', compact('notifications'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->notifications()->delete();

        return redirect()
            ->route('notifications.index')
            ->with('status', __('ui.notifications_cleared'));
    }
}
