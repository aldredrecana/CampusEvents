<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Http\Requests\ManualCheckInRequest;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Support\QrToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class AttendanceController extends Controller
{
    // Student: fresh signed code for the QR
    public function myCode(Request $request)
    {
        return response()->json(['token' => QrToken::make($request->user())]);
    }

    public function scan(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);

        $checkedIn = $event->attendances()->whereNotNull('checked_in_at')->count();
        $expected = $event->eligibleStudents()->count();

        return view('events.scan', compact('event', 'checkedIn', 'expected'));
    }

    public function store(Request $request, Event $event)
    {
        $this->authorizeOwner($request, $event);
        $request->validate(['token' => ['required', 'string']]);

        $data = QrToken::resolve($request->token);
        if (! $data) {
            return response()->json(['message' => 'Invalid or expired QR code. Wait for the student\'s fresh code.'], 422);
        }

        $student = User::find($data['user_id']);
        if (! $student) {
            return response()->json(['message' => 'Student not found.'], 404);
        }

        if (! $event->isScanOpen()) {
            return response()->json(['message' => 'Scanning is not open for this event right now.'], 422);
        }

        if (! $event->isEligible($student)) {
            return response()->json(['message' => "{$student->name} is not on the list for this event."], 403);
        }

        // One-time use: a code that was already scanned is rejected
        if (! Cache::add('qr_used:'.$data['nonce'], true, config('campus.qr_ttl_seconds') + 60)) {
            return response()->json(['message' => 'This code was already used.'], 422);
        }

                // Was this student already checked in before this scan?
        $alreadyIn = $event->attendances()
            ->where('user_id', $student->id)
            ->whereNotNull('checked_in_at')
            ->exists();

        $message = $this->record($event, $student, $request->user(), 'qr');
        $attendance = $event->attendances()->where('user_id', $student->id)->first();

        return response()->json([
            'message' => $message,
            'name' => $student->name,
            'section' => trim("{$student->course} {$student->year_level}-{$student->section}", ' -'),
            'status' => $attendance?->status,
            'repeat' => $alreadyIn,
            'total' => $event->attendances()->whereNotNull('checked_in_at')->count(),
        ]);
    }

    // ManualCheckInRequest already checked permission and validated the input
    public function manual(ManualCheckInRequest $request, Event $event)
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

        $message = $this->record($event, $student, $request->user(), 'manual', $request->note);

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
        $absent = $absentees->count();

        return view('events.attendees', compact('event', 'attendances', 'absentees', 'expected', 'present', 'late', 'absent'));
    }

    // Organizer/admin: remove a wrong check-in (gate staff cannot do this)
    public function destroy(Request $request, Event $event, Attendance $attendance)
    {
        Gate::authorize('manage', $event);
        abort_unless($attendance->event_id === $event->id, 404);

        $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $attendance->load('user');

        // Kept in storage/logs/laravel.log so every removal can be traced
        Log::warning('Check-in removed', [
            'event' => $event->id,
            'student' => $attendance->user_id,
            'student_number' => $attendance->user?->student_number,
            'checked_in_at' => $attendance->checked_in_at?->toDateTimeString(),
            'status' => $attendance->status,
            'removed_by' => $request->user()->id,
            'reason' => $request->reason,
        ]);

        $attendance->delete();

        return back()->with('success', "Check-in of {$attendance->user?->name} was removed.");
    }

    private function record(Event $event, User $student, User $scanner, string $source, ?string $note = null): string
    {
        $attendance = Attendance::createOrFirst([
            'event_id' => $event->id,
            'user_id' => $student->id,
        ]);

        if (! $attendance->checked_in_at) {
            $isLate = now()->gt($event->starts_at->copy()->addMinutes($event->grace_minutes));

            $attendance->update([
                'checked_in_at' => now(),
                'status' => $isLate ? AttendanceStatus::Late->value : AttendanceStatus::Present->value,
                'scanned_by' => $scanner->id,
                'source' => $source,
                'note' => $note,
            ]);

            return "{$student->name} checked in".($isLate ? ' (late).' : '.');
        }

        if (! $event->requires_checkout) {
            return "{$student->name} is already checked in.";
        }

        if (! $attendance->checked_out_at) {
            $minGap = config('campus.min_minutes_before_checkout');

            if ($attendance->checked_in_at->gt(now()->subMinutes($minGap))) {
                return "{$student->name} just checked in. Check-out opens after {$minGap} minutes.";
            }

            $attendance->update(['checked_out_at' => now()]);

            return "{$student->name} checked out.";
        }

        return "{$student->name} already checked out.";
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

        return view('my-attendance', compact('attended', 'missed', 'present', 'late'));
    }
}
