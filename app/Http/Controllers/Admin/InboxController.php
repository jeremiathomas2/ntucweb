<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Message;
use Illuminate\Http\Request;

class InboxController extends Controller
{
    public function index()
    {
        return view('admin.inbox.index', [
            'pageTitle' => 'Inbox',
            'messages' => Message::latest('id')->get(),
        ]);
    }

    public function toggleRead(Message $message)
    {
        $message->is_read = ! $message->is_read;
        $message->save();

        return back();
    }

    public function markAllRead()
    {
        Message::where('is_read', false)->update(['is_read' => true]);

        return back()->with('toast', 'All caught up');
    }

    public function destroy(Message $message)
    {
        $message->delete();
        ActivityLog::record('Message deleted');

        return back()->with('toast', 'Deleted');
    }
}
