<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\ExcuseRequest;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        // Events this user is assigned to scan (gate staff), even if they are not in the audience
        $staffEvents = $user->staffEvents()
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->get();

        if ($user->role === 'student') {
            $upcoming = Event::visibleTo($user)
                ->where('ends_at', '>=', now())
                ->orderBy('starts_at')
                                ->limit(5)
                ->get();

            // Attendance summary (same counting as the History page)
            $attended = $user->attendances()->whereNotNull('checked_in_at')->get();
            $missedIds = Event::visibleTo($user)
                ->where('ends_at', '<', now())
                ->where('ends_at', '>', $user->created_at)
                ->whereNotIn('id', $attended->pluck('event_id'))
                ->pluck('id');
            $excused = $user->excuseRequests()->where('status', 'approved')->whereIn('event_id', $missedIds)->count();

            $summary = [
                'on_time' => $attended->where('status', 'present')->count(),
                'late' => $attended->where('status', 'late')->count(),
                'excused' => $excused,
                'missed' => $missedIds->count() - $excused,
            ];
            $counted = $summary['on_time'] + $summary['late'] + $summary['missed']; // excused events don't count
            $summary['rate'] = $counted ? round(($summary['on_time'] + $summary['late']) / $counted * 100) : null;

            // Events in the list that this student is already checked in to
            $checkedInIds = $attended->pluck('event_id');

            return view('dashboard-student', compact('user', 'upcoming', 'staffEvents', 'summary', 'checkedInIds'));
        }

        // Admin sees all events, organizer sees only their own
        $events = Event::query()
            ->when($user->role !== 'admin', fn ($q) => $q->where('created_by', $user->id));

        $checkIns = Attendance::whereNotNull('checked_in_at')
            ->whereIn('event_id', (clone $events)->select('id'));

        $total = (clone $checkIns)->count();
        $onTime = (clone $checkIns)->where('status', 'present')->count();
        $late = (clone $checkIns)->where('status', 'late')->count();

        $stats = [
            'events' => (clone $events)->count(),
            'upcoming' => (clone $events)->where('starts_at', '>', now())->count(),
            'checkIns' => $total,
            'onTimeRate' => $total ? round($onTime / $total * 100) : 0,
            'lateRate' => $total ? round($late / $total * 100) : 0,
        ];

        // Chart: the 6 latest events that already started, oldest on the left
        $chart = (clone $events)
            ->where('starts_at', '<=', now())
            ->withCount([
                'attendances as on_time_count' => fn ($q) => $q->whereNotNull('checked_in_at')->where('status', 'present'),
                'attendances as late_count' => fn ($q) => $q->whereNotNull('checked_in_at')->where('status', 'late'),
            ])
            ->orderByDesc('starts_at')
            ->limit(6)
            ->get()
            ->reverse()
            ->values();

        // Still running now or starting later today
        $today = (clone $events)
            ->where('starts_at', '<=', now()->endOfDay())
            ->where('ends_at', '>=', now())
            ->withCount(['attendances as checked_in_count' => fn ($q) => $q->whereNotNull('checked_in_at')])
            ->orderBy('starts_at')
            ->get();

        $next = (clone $events)->where('starts_at', '>', now()->endOfDay())->orderBy('starts_at')->first();

        // Excuses waiting for a decision on this user's events (all events for admins)
        $pendingExcuses = ExcuseRequest::where('status', 'pending')
            ->whereIn('event_id', (clone $events)->select('id'))
            ->with(['user', 'event'])
            ->latest()
            ->get();

        return view('dashboard', compact('user', 'staffEvents', 'stats', 'chart', 'today', 'next', 'pendingExcuses'));
    }
}
