<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\CheckInService;
use App\Support\AttendanceSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

// The same rules as the website: same visibility, same permissions (EventPolicy), same check-in logic.
class EventController extends Controller
{
    // Events this user can see (students: only events meant for them)
    public function index(Request $request)
    {
        $events = Event::visibleTo($request->user())
            ->with('creator')
            ->when($request->query('status') === 'upcoming', fn ($q) => $q->where('starts_at', '>', now()))
            ->when($request->query('status') === 'ended', fn ($q) => $q->where('ends_at', '<', now()))
            ->when($request->query('status') === 'live', fn ($q) => $q->where('starts_at', '<=', now())->where('ends_at', '>=', now()))
            ->orderByDesc('starts_at')
            ->paginate(20)
            ->withQueryString();

        return EventResource::collection($events);
    }

    public function show(Request $request, Event $event)
    {
        $this->ensureCanSee($request, $event);

        return new EventResource($event->load('creator'));
    }

    // Full attendance list: organizer of the event, admin, or assigned gate staff
    public function attendance(Request $request, Event $event)
    {
        Gate::authorize('scan', $event);

        $rows = AttendanceSheet::rows($event);

        return response()->json([
            'event' => new EventResource($event->load('creator')),
            'summary' => AttendanceSheet::counts($rows) + ['expected' => count($rows)],
            'students' => array_map(fn ($r) => [
                'student_number' => $r['student']->student_number,
                'name' => $r['student']->name,
                'course' => $r['student']->course,
                'year_level' => $r['student']->year_level,
                'section' => $r['student']->section,
                'status' => $r['status'],
                'checked_in_at' => $r['attendance']?->checked_in_at?->toIso8601String(),
                'checked_out_at' => $r['attendance']?->checked_out_at?->toIso8601String(),
                'source' => $r['attendance']?->source,
            ], $rows),
        ]);
    }

    // Record a scanned student QR code (for a scanner device or mobile app)
    public function scan(Request $request, Event $event, CheckInService $checkIns)
    {
        Gate::authorize('scan', $event);
        $request->validate(['token' => ['required', 'string']]);

        [$status, $body] = $checkIns->scan($event, $request->token, $request->user());

        return response()->json($body, $status);
    }

    // ID sticker: after staff compared the photo (the scan answer had "verify": true), confirm the check-in
    public function confirmId(Request $request, Event $event, CheckInService $checkIns)
    {
        Gate::authorize('scan', $event);
        $request->validate(['token' => ['required', 'string']]);

        [$status, $body] = $checkIns->confirmSticker($event, $request->token, $request->user());

        return response()->json($body, $status);
    }

    private function ensureCanSee(Request $request, Event $event): void
    {
        $user = $request->user();

        $canSee = $user->role !== Role::Student->value
            || Event::visibleTo($user)->whereKey($event->id)->exists()
            || $event->staff()->where('users.id', $user->id)->exists();

        abort_unless($canSee, 404);
    }
}
