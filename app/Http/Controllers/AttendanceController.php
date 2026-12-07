<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Http\Requests\ManualCheckInRequest;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Services\CheckInService;
use App\Support\IdSticker;
use App\Support\QrToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceController extends Controller
{
    // Student: fresh signed code for the QR
    public function myCode(Request $request)
    {
        return response()->json(['token' => QrToken::make($request->user())]);
    }

    // Student: new QR key, so the QR on a lost phone stops working
    public function resetQr(Request $request)
    {
        $request->user()->resetQrSecret();

        return back()->with('success', 'New QR key made. Your QR on other phones no longer works.');
    }

    public function scan(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);

        $checkedIn = $event->attendances()->whereNotNull('checked_in_at')->count();
        $expected = $event->eligibleStudents()->count();

        return view('events.scan', compact('event', 'checkedIn', 'expected'));
    }

    public function store(Request $request, Event $event, CheckInService $checkIns)
    {
        $this->authorizeOwner($request, $event);
        $request->validate(['token' => ['required', 'string']]);

        [$status, $body] = $checkIns->scan($event, $request->token, $request->user());

        return response()->json($body, $status);
    }

    // ID sticker: staff compared the photo and pressed "Yes, that's them"
    public function confirmId(Request $request, Event $event, CheckInService $checkIns)
    {
        $this->authorizeOwner($request, $event);
        $request->validate(['token' => ['required', 'string']]);

        [$status, $body] = $checkIns->confirmSticker($event, $request->token, $request->user());

        return response()->json($body, $status);
    }

    // ID sticker: the photo did not match the person. Nothing is recorded except the activity log.
    public function rejectId(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);
        $request->validate(['token' => ['required', 'string']]);

        $student = IdSticker::resolve($request->token);
        abort_unless($student, 422);

        ActivityLog::record('checkin.rejected', "ID check failed: the person did not match the photo of {$student->name}", $event, $student);

        return response()->json([
            'title' => 'Not checked in',
            'message' => "The failed ID check of {$student->name} was saved in the activity log.",
        ]);
    }

    // ManualCheckInRequest already checked permission and validated the input
    public function manual(ManualCheckInRequest $request, Event $event, CheckInService $checkIns)
    {
        $student = User::where('student_number', $request->student_number)->first();

        if (! $student) {
            return back()->withErrors(['student_number' => 'No student with that number.'])->withInput();
        }

        if (! $event->isScanOpen() && $request->user()->role !== Role::Admin->value) {
            return back()->withErrors(['student_number' => 'Check-in is not open for this event.'])->withInput();
        }

        if (! $event->isEligible($student)) {
            return back()->withErrors(['student_number' => "{$student->name} is not on the list for this event."])->withInput();
        }

        $message = $checkIns->record($event, $student, $request->user(), 'manual', $request->note);

        ActivityLog::record('checkin.manual', "Checked in {$student->name} by hand", $event, $student, ['reason' => $request->note]);

        return back()->with('success', $message);
    }

    public function attendees(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);

        $attendances = $event->attendances()
            ->with(['user', 'scanner'])
            ->whereNotNull('checked_in_at')
            ->orderBy('checked_in_at')
            ->get();

        $absentees = $event->eligibleStudents()
            ->whereNotIn('id', $attendances->pluck('user_id'))
            ->orderBy('section')
            ->orderBy('name')
            ->get();

        $expected = $event->eligibleStudents()->count();
        $present = $attendances->where('status', AttendanceStatus::Present->value)->count();
        $late = $attendances->where('status', AttendanceStatus::Late->value)->count();

        // Excuse requests: approved ones don't count as absent
        $excuses = $event->excuseRequests()->with(['user', 'reviewer'])->latest()->get();
        $excusedIds = $excuses->where('status', 'approved')->pluck('user_id');
        $excused = $absentees->whereIn('id', $excusedIds)->count();
        $absent = $absentees->count() - $excused;

        return view('events.attendees', compact(
            'event', 'attendances', 'absentees', 'expected', 'present', 'late', 'absent', 'excused', 'excuses', 'excusedIds'
        ));
    }

    // Organizer/admin: remove a wrong check-in (gate staff cannot do this)
    public function destroy(Request $request, Event $event, Attendance $attendance)
    {
        Gate::authorize('manage', $event);
        abort_unless($attendance->event_id === $event->id, 404);

        $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $attendance->load('user');

        // Saved in the activity log so every removal can be traced (Admin > Activity log)
        ActivityLog::record('checkin.removed', "Removed the check-in of {$attendance->user?->name}", $event, $attendance->user, [
            'reason' => $request->reason,
            'checked_in_at' => $attendance->checked_in_at?->format('M j, Y g:i A'),
            'status' => $attendance->status,
        ]);

        $attendance->delete();

        return back()->with('success', "Check-in of {$attendance->user?->name} was removed.");
    }

    private function authorizeOwner(Request $request, Event $event): void
    {
        Gate::authorize('scan', $event); // rules are in app/Policies/EventPolicy.php
    }

    public function history(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === Role::Student->value, 403);

        $attended = $user->attendances()
            ->whereNotNull('checked_in_at')
            ->with(['event' => fn ($q) => $q->withTrashed()])
            ->orderByDesc('checked_in_at')
            ->get()
            ->filter(fn ($a) => $a->event);

        $missed = Event::visibleTo($user)
            ->where('ends_at', '<', now())
            ->where('ends_at', '>', $user->created_at)
            ->whereNotIn('id', $attended->pluck('event_id'))
            ->orderByDesc('ends_at')
            ->get();

        $present = $attended->where('status', AttendanceStatus::Present->value)->count();
        $late = $attended->where('status', AttendanceStatus::Late->value)->count();

        // This student's excuse requests, by event id
        $excuses = $user->excuseRequests()->get()->keyBy('event_id');

        return view('my-attendance', compact('attended', 'missed', 'present', 'late', 'excuses'));
    }
}
