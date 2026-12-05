<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\EventRequest;
use App\Models\ActivityLog;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->query('q'));

        $events = Event::visibleTo($user)
            ->when($search !== '', function ($query) use ($search) {
                $op = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like'; // case-insensitive search
                $query->where(fn ($q) => $q->where('title', $op, "%{$search}%")->orWhere('venue', $op, "%{$search}%"));
            })
            ->with([
                'creator',
                // Load only this user's staff assignment, so the Scan button check needs no extra query per event
                'staff' => fn ($q) => $q->where('users.id', $user->id),
            ])
            ->orderBy('starts_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('events.index', compact('events', 'search'));
    }

    // Event details: students see events meant for them (or ones they scan for), staff roles see all
    public function show(Request $request, Event $event)
    {
        $user = $request->user();

        $canSee = $user->role !== Role::Student->value
            || Event::visibleTo($user)->whereKey($event->id)->exists()
            || $event->staff()->where('users.id', $user->id)->exists();

        abort_unless($canSee, 404);

        $event->load('creator');
        $attendance = $event->attendances()->where('user_id', $user->id)->first();
        $excuse = $event->excuseRequests()->where('user_id', $user->id)->first();

        return view('events.show', compact('event', 'attendance', 'excuse'));
    }

    public function create()
    {
        return view('events.create');
    }

    public function store(EventRequest $request)
    {
        $data = $request->eventData();
        $data['created_by'] = $request->user()->id;

        Event::create($data);

        return redirect()->route('events.index')->with('success', 'Event created.');
    }

    public function edit(Event $event)
    {
        Gate::authorize('manage', $event);

        return view('events.edit', compact('event'));
    }

    // EventRequest already checked that this user can manage the event
    public function update(EventRequest $request, Event $event)
    {
        $event->update($request->eventData());

        return redirect()->route('events.index')->with('success', 'Event updated.');
    }

    public function destroy(Event $event)
    {
        Gate::authorize('manage', $event);
        $event->delete();
        ActivityLog::record('event.archived', "Archived {$event->title}", $event);

        return redirect()->route('events.index')->with('success', 'Event archived.');
    }

    public function archived(Request $request)
    {
        $user = $request->user();

        $events = Event::onlyTrashed()
            ->when($user->role !== Role::Admin->value, fn ($q) => $q->where('created_by', $user->id))
            ->orderBy('deleted_at', 'desc')
            ->paginate(10);

        return view('events.archived', compact('events'));
    }

    public function restore(Event $event)
    {
        Gate::authorize('manage', $event);
        $event->restore();
        ActivityLog::record('event.restored', "Restored {$event->title}", $event);

        return redirect()->route('events.index')->with('success', 'Event restored.');
    }
}
