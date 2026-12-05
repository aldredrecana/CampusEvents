<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\ExcuseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ExcuseController extends Controller
{
    // Student: explain why they missed an event
    public function store(Request $request, Event $event)
    {
        $student = $request->user();
        abort_unless($student->role === Role::Student->value, 403);

        // Only for events meant for this student that already started
        abort_unless(Event::visibleTo($student)->whereKey($event->id)->exists(), 404);

        if ($event->starts_at->isFuture()) {
            return back()->withErrors(['reason' => 'You can explain an absence once the event has started.']);
        }

        if ($event->attendances()->where('user_id', $student->id)->whereNotNull('checked_in_at')->exists()) {
            return back()->withErrors(['reason' => 'You are already checked in to this event.']);
        }

        if ($event->excuseRequests()->where('user_id', $student->id)->exists()) {
            return back()->withErrors(['reason' => 'You already sent an excuse for this event.']);
        }

        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:500']]);

        $event->excuseRequests()->create(['user_id' => $student->id, 'reason' => $data['reason']]);

        ActivityLog::record('excuse.submitted', "{$student->name} sent an excuse for {$event->title}", $event, $student);

        return back()->with('success', 'Excuse sent. The organizer will review it.');
    }

    // Organizer/admin: approve or reject an excuse
    public function review(Request $request, Event $event, ExcuseRequest $excuse)
    {
        Gate::authorize('manage', $event);
        abort_unless($excuse->event_id === $event->id, 404);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:255'],
        ]);

        $excuse->update([
            'status' => $data['decision'],
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        $excuse->load('user');
        $verb = $data['decision'] === 'approved' ? 'Approved' : 'Rejected';

        ActivityLog::record("excuse.{$data['decision']}", "{$verb} the excuse of {$excuse->user->name}", $event, $excuse->user, [
            'reason' => $excuse->reason,
            'note' => $excuse->review_note,
        ]);

        return back()->with('success', "{$verb} the excuse of {$excuse->user->name}.");
    }
}
