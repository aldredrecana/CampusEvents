<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\AttendanceSheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function event(Request $request, Event $event)
    {
        Gate::authorize('manage', $event);

        $rows = array_map(fn ($r) => $this->row($r), AttendanceSheet::rows($event));

        $filename = Str::slug($event->title).'-attendance.csv';

        return response()->streamDownload(function () use ($rows, $event) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows names like "Peña" correctly

            fputcsv($out, ['Event', $this->safe($event->title)]);
            fputcsv($out, ['Venue', $this->safe($event->venue)]);
            fputcsv($out, ['Schedule', $event->starts_at->format('M d, Y h:i A').' to '.$event->ends_at->format('M d, Y h:i A')]);
            fputcsv($out, []);
            fputcsv($out, ['Student No.', 'Name', 'Course', 'Year', 'Section', 'Status', 'Check-in', 'Check-out', 'Source', 'Scanned by', 'Note']);

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Printable report (Print / Save as PDF from the browser)
    public function print(Request $request, Event $event)
    {
        Gate::authorize('manage', $event);

        $event->load('creator');
        $rows = AttendanceSheet::rows($event);
        $counts = AttendanceSheet::counts($rows);

        return view('events.report-print', compact('event', 'rows', 'counts'));
    }

    private function row(array $r): array
    {
        ['student' => $student, 'attendance' => $attendance, 'status' => $status] = $r;
        $checkedIn = (bool) $attendance;

        return [
            $this->safe($student->student_number),
            $this->safe($student->name),
            $this->safe($student->course),
            $student->year_level,
            $this->safe($student->section),
            $status,
            $checkedIn ? $attendance->checked_in_at->format('Y-m-d H:i') : '',
            $attendance?->checked_out_at?->format('Y-m-d H:i') ?? '',
            $checkedIn ? strtoupper($attendance->source) : '',
            $this->safe($attendance?->scanner?->name),
            $this->safe($attendance?->note),
        ];
    }

    // Stops spreadsheet formulas ("=...", "+...") typed into names or notes from running in Excel
    private function safe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
