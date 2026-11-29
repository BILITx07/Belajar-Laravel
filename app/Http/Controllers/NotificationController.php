<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filterType = $request->input('type', 'all');
        $perPage    = 15;

        $query = Notification::with('submission')
            ->where('user_id', auth()->id())
            ->when($filterType !== 'all', fn($q) => $q->where('type', $filterType))
            ->latest();

        $notifications = $query->paginate($perPage)->withQueryString();

        // Auto-mark all as read when viewing the page
        Notification::where('user_id', auth()->id())->where('is_read', false)->update(['is_read' => true]);

        $stats = [
            'total'      => Notification::where('user_id', auth()->id())->count(),
            'unread'     => 0, // just marked all read
            'approved'   => Notification::where('user_id', auth()->id())->where('type', 'approved')->count(),
            'rejected'   => Notification::where('user_id', auth()->id())->where('type', 'rejected')->count(),
            'new_upload' => Notification::where('user_id', auth()->id())->where('type', 'new_upload')->count(),
        ];

        return view('admin.notifications.index', compact('notifications', 'stats', 'filterType'));
    }

    public function open(int $id)
    {
        $notif = Notification::where('id', $id)->where('user_id', auth()->id())->first();

        if ($notif) {
            $notif->update(['is_read' => true]);

            if ($notif->type === 'new_upload' && auth()->user()->isSuperAdmin()) {
                return redirect()->route('admin.review.index');
            }

            return redirect()->route('admin.submissions.index');
        }

        return redirect()->route('admin.notifications.index');
    }

    public function markRead(int $id)
    {
        Notification::where('id', $id)->where('user_id', auth()->id())->update(['is_read' => true]);
        $remaining = Notification::where('user_id', auth()->id())->where('is_read', false)->count();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['success' => true, 'remaining' => $remaining]);
        }

        return redirect()->back()->with('success', 'Notifikasi telah ditandai dibaca.');
    }

    public function readAll()
    {
        Notification::where('user_id', auth()->id())->where('is_read', false)->update(['is_read' => true]);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json(['success' => true, 'remaining' => 0]);
        }

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai sebagai sudah dibaca.');
    }

    public function destroy(int $id)
    {
        Notification::where('id', $id)->where('user_id', auth()->id())->delete();
        return redirect()->back()->with('success', 'Notifikasi dihapus.');
    }

    public function destroyAll()
    {
        Notification::where('user_id', auth()->id())->delete();
        return redirect()->back()->with('success', 'Semua notifikasi berhasil dihapus.');
    }
}
