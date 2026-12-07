<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Support\IdSticker;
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
     * Check a scanned code and record attendance.
     * Phone QR: checked in right away. ID sticker: first returns the student's photo to verify.
     * Returns [HTTP status code, JSON body].
     */
    public function scan(Event $event, string $token, User $scanner): array
    {
        if (IdSticker::isSticker($token)) {
            return $this->lookupSticker($event, $token);
        }

        $data = QrToken::resolve($token);
        if (! $data) {
            return [422, ['message' => 'Invalid or expired QR code. Wait for the student\'s fresh code.']];
        }

        $student = User::find($data['user_id']);
        if (! $student) {
            return [404, ['message' => 'Student not found.']];
        }

        if ($error = $this->cannotCheckIn($event, $student)) {
            return $error;
        }

        // One-time use: a code that was already scanned is rejected
        if (! Cache::add('qr_used:'.$data['nonce'], true, QrToken::usedSeconds())) {
            return [422, ['message' => 'This code was already used.']];
        }

        return $this->checkIn($event, $student, $scanner, 'qr');
    }

    // ID sticker scanned: don't check in yet, send the photo so staff can compare faces
    public function lookupSticker(Event $event, string $token): array
    {
        $student = IdSticker::resolve($token);
        if (! $student) {
            return [422, ['message' => 'This ID sticker is not valid. Use manual check-in.']];
        }

        if ($error = $this->cannotCheckIn($event, $student)) {
            return $error;
        }

        // Already in and nothing else to record (no check-out needed)
        $attendance = $event->attendances()->where('user_id', $student->id)->first();
        if ($attendance?->checked_in_at && (! $event->requires_checkout || $attendance->checked_out_at)) {
            return [200, $this->studentInfo($student) + [
                'message' => "{$student->name} is already checked in.",
                'status' => $attendance->status,
                'repeat' => true,
                'total' => $this->total($event),
            ]];
        }

        return [200, $this->studentInfo($student) + [
            'verify' => true,
            'token' => trim($token),
            'message' => $student->photo_path
                ? 'Compare the photo with the person in front of you.'
                : 'No photo on file. Check the photo on their school ID instead.',
        ]];
    }

    // Staff pressed "Yes, that's them" after comparing the photo
    public function confirmSticker(Event $event, string $token, User $scanner): array
    {
        $student = IdSticker::resolve($token);
        if (! $student) {
            return [422, ['message' => 'This ID sticker is not valid. Use manual check-in.']];
        }

        if ($error = $this->cannotCheckIn($event, $student)) {
            return $error;
        }

        return $this->checkIn($event, $student, $scanner, 'id', 'School ID, photo checked');
    }

    // Rules shared by phone QR and ID stickers. Returns an error response, or null if OK.
    private function cannotCheckIn(Event $event, User $student): ?array
    {
        if (! $event->isScanOpen()) {
            return [422, ['message' => 'Scanning is not open for this event right now.']];
        }

        if (! $event->isEligible($student)) {
            return [403, ['message' => "{$student->name} is not on the list for this event."]];
        }

        return null;
    }

    private function checkIn(Event $event, User $student, User $scanner, string $source, ?string $note = null): array
    {
        // Was this student already checked in before this scan?
        $alreadyIn = $event->attendances()
            ->where('user_id', $student->id)
            ->whereNotNull('checked_in_at')
            ->exists();

        $message = $this->record($event, $student, $scanner, $source, $note);
        $attendance = $event->attendances()->where('user_id', $student->id)->first();

        return [200, $this->studentInfo($student) + [
            'message' => $message,
            'status' => $attendance?->status,
            'repeat' => $alreadyIn,
            'total' => $this->total($event),
        ]];
    }

    private function studentInfo(User $student): array
    {
        return [
            'name' => $student->name,
            'student_number' => $student->student_number,
            'section' => trim("{$student->course} {$student->year_level}-{$student->section}", ' -'),
            'photo_url' => $student->photoUrl(),
        ];
    }

    private function total(Event $event): int
    {
        return $event->attendances()->whereNotNull('checked_in_at')->count();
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
