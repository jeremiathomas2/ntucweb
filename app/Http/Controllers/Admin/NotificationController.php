<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    use ResolvesPerPage;

    public function index(Request $request)
    {
        $user = $request->user();

        return view('admin.notifications.index', [
            'pageTitle' => 'Notifications',
            'notifications' => $user->notifications()->paginate($this->perPage($request, 25))->withQueryString(),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('toast', 'All notifications marked as read');
    }

    public function markRead(Request $request, DatabaseNotification $notification)
    {
        $this->authorizeOwnership($request, $notification);

        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        return $url ? redirect($url) : back();
    }

    public function destroy(Request $request, DatabaseNotification $notification)
    {
        $this->authorizeOwnership($request, $notification);

        $notification->delete();

        return back()->with('toast', 'Notification removed');
    }

    /**
     * Ensure the notification belongs to the authenticated user.
     */
    protected function authorizeOwnership(Request $request, DatabaseNotification $notification): void
    {
        $user = $request->user();

        abort_unless(
            (int) $notification->notifiable_id === (int) $user->getKey()
                && $notification->notifiable_type === $user->getMorphClass(),
            404,
        );
    }
}
