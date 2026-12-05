<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Admin page: every important change, newest first
class ActivityLogController extends Controller
{
    public function __invoke(Request $request)
    {
        $action = (string) $request->query('action');
        $search = trim((string) $request->query('q'));

        $logs = ActivityLog::query()
            ->with(['user', 'event', 'targetUser'])
            ->when(array_key_exists($action, ActivityLog::ACTIONS), fn ($q) => $q->where('action', $action))
            ->when($search !== '', function ($query) use ($search) {
                $op = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like'; // case-insensitive search
                $query->where('description', $op, "%{$search}%");
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.activity', compact('logs', 'action', 'search'));
    }
}
