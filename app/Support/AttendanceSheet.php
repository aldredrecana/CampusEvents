<?php

namespace App\Support;

use App\Models\Event;

/**
 * The full attendance list of one event: every expected student plus anyone checked in,
 * each with a final status: On time, Late, Excused, Absent, or Not yet in.
 * Used by the printable report, the CSV export and the API, so all three always agree.
 */
class AttendanceSheet
{
    public static function rows(Event $event): array
    {
        $attendances = $event->attendances()->with(['user', 'scanner'])->get()->keyBy('user_id');
        $excused = $event->excuseRequests()->where('status', 'approved')->pluck('user_id')->all();
        $students = $event->eligibleStudents()->orderBy('section')->orderBy('name')->get();
        $ended = $event->ends_at->isPast();

        $make = function ($student, $attendance) use ($excused, $ended) {
            $checkedIn = $attendance && $attendance->checked_in_at;
            $status = match (true) {
                $checkedIn => $attendance->status === 'late' ? 'Late' : 'On time',
                in_array($student->id, $excused) => 'Excused',
                default => $ended ? 'Absent' : 'Not yet in',
            };

            return ['student' => $student, 'attendance' => $checkedIn ? $attendance : null, 'status' => $status];
        };

        $rows = $students->map(fn ($s) => $make($s, $attendances->get($s->id)))->all();

        // Anyone checked in who is no longer in the audience (for example, the audience was edited later)
        foreach ($attendances as $userId => $attendance) {
            if ($attendance->checked_in_at && ! $students->contains('id', $userId)) {
                $rows[] = $make($attendance->user, $attendance);
            }
        }

        return $rows;
    }

    // Totals like ['On time' => 12, 'Late' => 3, ...]
    public static function counts(array $rows): array
    {
        $counts = array_fill_keys(['On time', 'Late', 'Excused', 'Absent', 'Not yet in'], 0);
        foreach ($rows as $row) {
            $counts[$row['status']]++;
        }

        return $counts;
    }
}
