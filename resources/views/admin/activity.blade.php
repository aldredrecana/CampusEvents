<x-app-layout>
    <x-slot name="header">
        <h2>Activity log</h2>
        <p class="mt-1 text-sm text-gray-500">Every important change: who did it, when, and why.</p>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4 px-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-gray-200 p-4">
                <div class="relative min-w-0 flex-1">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input type="search" name="q" value="{{ $search }}" placeholder="Search names or events"
                        class="w-full rounded-lg border-gray-200 bg-gray-50 pl-9 text-sm focus:border-maroon-600 focus:ring-maroon-600">
                </div>
                <select name="action" onchange="this.form.submit()"
                    class="rounded-lg border-gray-200 bg-gray-50 text-sm focus:border-maroon-600 focus:ring-maroon-600">
                    <option value="">All actions</option>
                    @foreach (\App\Models\ActivityLog::ACTIONS as $key => $label)
                        <option value="{{ $key }}" @selected($action === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="text-xs font-medium text-gray-500">{{ $logs->total() }}
                    {{ Str::plural('entry', $logs->total()) }}</span>
            </form>

            <ul class="divide-y divide-gray-100">
                @forelse ($logs as $log)
                    @php
                        $tone = match (true) {
                            str_ends_with($log->action, 'removed'),
                            $log->action === 'checkin.rejected',
                            $log->action === 'excuse.rejected',
                            $log->action === 'event.archived'
                                => 'bg-red-50 text-red-700',
                            str_starts_with($log->action, 'excuse') => 'bg-sky-50 text-sky-700',
                            str_starts_with($log->action, 'user') => 'bg-gold-50 text-gold-800',
                            default => 'bg-green-50 text-green-700',
                        };
                    @endphp
                    <li class="flex flex-col gap-1 px-4 py-3 sm:flex-row sm:items-start sm:gap-4">
                        <div class="w-36 shrink-0 text-xs text-gray-500">
                            <div class="font-medium text-gray-700">{{ $log->created_at->format('M j, Y') }}</div>
                            {{ $log->created_at->format('g:i A') }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $tone }}">{{ $log->actionLabel() }}</span>
                                <span class="text-sm text-gray-900">{{ $log->description }}</span>
                            </div>
                            <div class="mt-1 text-xs text-gray-500">
                                By {{ $log->user?->name ?? 'a deleted user' }}
                                @if ($log->event)
                                    &middot; Event:
                                    @if ($log->event->trashed())
                                        {{ $log->event->title }} (archived)
                                    @else
                                        <a href="{{ route('events.show', $log->event) }}"
                                            class="text-maroon-700 hover:underline">{{ $log->event->title }}</a>
                                    @endif
                                @endif
                            </div>
                            @if (!empty($log->details['reason']) || !empty($log->details['note']))
                                <div class="mt-1 rounded-lg bg-gray-50 px-3 py-1.5 text-xs text-gray-600">
                                    @if (!empty($log->details['reason']))
                                        <span class="font-semibold">Reason:</span> {{ $log->details['reason'] }}
                                    @endif
                                    @if (!empty($log->details['note']))
                                        <span class="font-semibold">Note:</span> {{ $log->details['note'] }}
                                    @endif
                                </div>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="p-10 text-center text-sm text-gray-500">Nothing here yet. Changes like removing a
                        check-in or
                        approving an excuse will show up here.</li>
                @endforelse
            </ul>
        </div>

        <div>{{ $logs->links() }}</div>
    </div>
</x-app-layout>
