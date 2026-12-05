<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Support\QrToken;
use Illuminate\Support\Facades\Cache;

/**
 * All check-in rules in one place.
 * The website scanner (AttendanceController) and the API (Api\EventController) both call this,
 * so they always follow exactly the same rules.
 */
class CheckInService
{
    /**
     * Check a scanned QR code and record attendance.
     * Returns [HTTP status code, JSON body].
     */
    public function scan(Event $event, string $token, User $scanner): array
    {
        $data = QrToken::resolve($token);
        if (! $data) {
            return [422, ['message' => 'Invalid or expired QR code. Wait for the student\'s fresh code.']];
        }

        $student = User::find($data['user_id']);
        if (! $student) {
            return [404, ['message' => 'Student not found.']];
        }

        if (! $event->isScanOpen()) {
            return [422, ['message' => 'Scanning is not open for this event right now.']];
        }

        if (! $event->isEligible($student)) {
            return [403, ['message' => "{$student->name} is not on the list for this event."]];
        }

        // One-time use: a code that was already scanned is rejected
        if (! Cache::add('qr_used:'.$data['nonce'], true, config('campus.qr_ttl_seconds') + 60)) {
            return [422, ['message' => 'This code was already used.']];
        }

        // Was this student already checked in before this scan?
        $alreadyIn = $event->attendances()
            ->where('user_id', $student->id)
            ->whereNotNull('checked_in_at')
            ->exists();

        $message = $this->record($event, $student, $scanner, 'qr');
        $attendance = $event->attendances()->where('user_id', $student->id)->first();

        return [200, [
            'message' => $message,
            'name' => $student->name,
            'student_number' => $student->student_number,
            'section' => trim("{$student->course} {$student->year_level}-{$student->section}", ' -'),
            'status' => $attendance?->status,
            'repeat' => $alreadyIn,
            'total' => $event->attendances()->whereNotNull('checked_in_at')->count(),
        ]];
    }

    // Save the check-in (or check-out). Returns a message for the person scanning.
    public function record(Event $event, User $student, User $scanner, string $source, ?string $note = null): string
    {
        $attendance = Attendance::createOrFirst([
            'event_id' => $event->id,
            'user_id' => $student->id,
        ]);

        if (! $attendance->checked_in_at) {
            $isLate = now()->gt($event->lateAfter());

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
}
