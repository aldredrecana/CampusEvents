@php
    $roleBadge = [
        'admin' => 'bg-maroon-50 text-maroon-700 ring-maroon-600/20',
        'organizer' => 'bg-gold-50 text-gold-800 ring-gold-600/20',
        'student' => 'bg-gray-100 text-gray-700 ring-gray-500/20',
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2>Users</h2>
        <p class="mt-1 text-sm text-gray-500">Everyone with an account. Change roles and student details here.</p>
        <a href="{{ route('admin.id-stickers') }}" target="_blank"
            class="mt-3 inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
            <x-icon name="qr" class="h-4 w-4" /> Print ID stickers
        </a>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-4 px-4 sm:px-6 lg:px-8">
        @if (session('success'))
            <x-alert>{{ session('success') }}</x-alert>
        @endif

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-gray-200 p-4">
                <div class="relative min-w-0 flex-1">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input type="search" name="q" value="{{ $search }}"
                        placeholder="Search name, email or student number"
                        class="w-full rounded-lg border-gray-200 bg-gray-50 pl-9 text-sm focus:border-maroon-600 focus:ring-maroon-600">
                </div>
                <span class="text-xs font-medium text-gray-500">{{ $users->total() }}
                    {{ Str::plural('user', $users->total()) }}</span>
            </form>

            {{-- Computers: table --}}
            <table class="hidden min-w-full text-sm md:table">
                <thead
                    class="border-b border-gray-200 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Student no.</th>
                        <th class="px-4 py-3">Program</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($users as $u)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900">{{ $u->name }}</div>
                                <div class="text-xs text-gray-500">{{ $u->email }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $u->student_number ?? '-' }}</td>
                            <td class="px-4 py-3 text-gray-700">
                                {{ $u->course ? "{$u->course} {$u->year_level}-{$u->section}" : '-' }}</td>
                            <td class="px-4 py-3">
                                <span
                                    class="{{ $roleBadge[$u->role] ?? $roleBadge['student'] }} rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset">{{ ucfirst($u->role) }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.users.edit', $u) }}"
                                    class="text-xs font-semibold text-maroon-700 hover:underline">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-gray-500">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Phones: cards --}}
            <ul class="divide-y divide-gray-100 md:hidden">
                @forelse ($users as $u)
                    <li>
                        <a href="{{ route('admin.users.edit', $u) }}"
                            class="flex items-center justify-between gap-3 p-4">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-gray-900">{{ $u->name }}</div>
                                <div class="truncate text-xs text-gray-500">{{ $u->student_number ?? $u->email }}</div>
                            </div>
                            <span
                                class="{{ $roleBadge[$u->role] ?? $roleBadge['student'] }} shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset">{{ ucfirst($u->role) }}</span>
                        </a>
                    </li>
                @empty
                    <li class="p-10 text-center text-sm text-gray-500">No users found.</li>
                @endforelse
            </ul>
        </div>

        <div>{{ $users->links() }}</div>
    </div>
</x-app-layout>
