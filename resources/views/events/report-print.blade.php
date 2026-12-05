@php
    $audience = collect([
        $event->target_courses ? implode(', ', $event->target_courses) : 'All programs',
        $event->target_year_levels ? 'Year ' . implode(', ', $event->target_year_levels) : 'All years',
        $event->target_sections ? 'Section ' . implode(', ', $event->target_sections) : 'All sections',
    ])->implode(' · ');
    $checkedIn = ($counts['On time'] ?? 0) + ($counts['Late'] ?? 0);
    $total = count($rows);
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Attendance report: {{ $event->title }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pup-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4;
            margin: 14mm;
        }

        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            thead {
                display: table-header-group;
            }

            /* repeat the table header on every page */
            tr {
                break-inside: avoid;
            }
        }
    </style>
</head>

<body class="bg-gray-100 font-sans text-gray-900 antialiased print:bg-white">

    {{-- Toolbar (not printed) --}}
    <div class="sticky top-0 z-10 border-b border-gray-200 bg-white print:hidden">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('events.attendees', $event) }}"
                class="text-sm font-semibold text-maroon-700 hover:underline">&larr; Back to attendance</a>
            <div class="flex items-center gap-3">
                <span class="hidden text-xs text-gray-500 sm:inline">Tip: choose "Save as PDF" in the print window to
                    get a PDF.</span>
                <button onclick="window.print()"
                    class="rounded-lg bg-maroon-700 px-4 py-2 text-sm font-semibold text-white hover:bg-maroon-800">Print
                    / Save as PDF</button>
            </div>
        </div>
    </div>

    {{-- The paper --}}
    <main class="mx-auto my-6 max-w-4xl bg-white p-8 shadow-sm print:my-0 print:max-w-none print:p-0 print:shadow-none">

        <header class="flex items-center gap-4 border-b-2 border-maroon-700 pb-4">
            <img src="{{ asset('images/pup-logo.png') }}" alt="" class="h-16 w-16">
            <div class="flex-1">
                <div class="text-xs uppercase tracking-wider text-gray-500">Republic of the Philippines</div>
                <div class="text-lg font-bold text-maroon-800">Polytechnic University of the Philippines</div>
                <div class="text-sm text-gray-700">Calauan Campus</div>
            </div>
            <div class="text-right">
                <div class="text-sm font-bold uppercase tracking-wide text-gray-900">Attendance Report</div>
                <div class="text-xs text-gray-500">CampusEvents</div>
            </div>
        </header>

        <section class="mt-5">
            <h1 class="text-xl font-bold">{{ $event->title }}</h1>
            <dl class="mt-2 grid grid-cols-1 gap-x-8 gap-y-1 text-sm sm:grid-cols-2 print:grid-cols-2">
                <div>
                    <dt class="inline font-semibold">Date:</dt>
                    <dd class="inline">{{ $event->starts_at->format('l, F j, Y') }}</dd>
                </div>
                <div>
                    <dt class="inline font-semibold">Time:</dt>
                    <dd class="inline">{{ $event->starts_at->format('g:i A') }} - {{ $event->ends_at->format('g:i A') }}
                    </dd>
                </div>
                <div>
                    <dt class="inline font-semibold">Venue:</dt>
                    <dd class="inline">{{ $event->venue }}</dd>
                </div>
                <div>
                    <dt class="inline font-semibold">Organizer:</dt>
                    <dd class="inline">{{ $event->creator?->name ?? 'Unknown' }}</dd>
                </div>
                <div>
                    <dt class="inline font-semibold">Audience:</dt>
                    <dd class="inline">{{ $audience }}</dd>
                </div>
                <div>
                    <dt class="inline font-semibold">Late after:</dt>
                    <dd class="inline">{{ $event->lateAfter()->format('g:i A') }}</dd>
                </div>
            </dl>
        </section>

        {{-- Totals --}}
        <section class="mt-5 grid grid-cols-5 gap-2 text-center">
            @foreach ([['Expected', $total, 'border-gray-300'], ['On time', $counts['On time'] ?? 0, 'border-green-600'], ['Late', $counts['Late'] ?? 0, 'border-amber-500'], ['Excused', $counts['Excused'] ?? 0, 'border-sky-600'], [$event->ends_at->isPast() ? 'Absent' : 'Not yet in', ($counts['Absent'] ?? 0) + ($counts['Not yet in'] ?? 0), 'border-red-600']] as [$label, $value, $border])
                <div class="rounded-lg border-t-4 {{ $border }} bg-gray-50 px-2 py-2">
                    <div class="text-xl font-bold">{{ $value }}</div>
                    <div class="text-xs text-gray-600">{{ $label }}</div>
                </div>
            @endforeach
        </section>
        <p class="mt-2 text-xs text-gray-500">Turnout: {{ $total ? round(($checkedIn / $total) * 100) : 0 }}%
            ({{ $checkedIn }} of {{ $total }} checked in)</p>

        {{-- Student list --}}
        <table class="mt-4 w-full border-collapse text-xs">
            <thead>
                <tr class="border-y border-gray-300 bg-gray-50 text-left">
                    <th class="px-2 py-1.5">#</th>
                    <th class="px-2 py-1.5">Student no.</th>
                    <th class="px-2 py-1.5">Name</th>
                    <th class="px-2 py-1.5">Program</th>
                    <th class="px-2 py-1.5">Status</th>
                    <th class="px-2 py-1.5">Check-in</th>
                    @if ($event->requires_checkout)
                        <th class="px-2 py-1.5">Check-out</th>
                    @endif
                    <th class="px-2 py-1.5">Note</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $i => $r)
                    @php
                        $color =
                            [
                                'On time' => 'text-green-700',
                                'Late' => 'text-amber-700',
                                'Excused' => 'text-sky-700',
                                'Absent' => 'text-red-700',
                            ][$r['status']] ?? 'text-gray-600';
                    @endphp
                    <tr class="border-b border-gray-200">
                        <td class="px-2 py-1.5 text-gray-500">{{ $i + 1 }}</td>
                        <td class="px-2 py-1.5 font-mono">{{ $r['student']->student_number ?? '-' }}</td>
                        <td class="px-2 py-1.5 font-medium">{{ $r['student']->name }}</td>
                        <td class="px-2 py-1.5">{{ $r['student']->course }}
                            {{ $r['student']->year_level }}-{{ $r['student']->section }}</td>
                        <td class="px-2 py-1.5 font-semibold {{ $color }}">{{ $r['status'] }}</td>
                        <td class="px-2 py-1.5">{{ $r['attendance']?->checked_in_at?->format('g:i A') ?? '' }}</td>
                        @if ($event->requires_checkout)
                            <td class="px-2 py-1.5">{{ $r['attendance']?->checked_out_at?->format('g:i A') ?? '' }}
                            </td>
                        @endif
                        <td class="px-2 py-1.5 text-gray-600">
                            {{ $r['attendance']?->source === 'manual' ? 'Manual: ' . $r['attendance']->note : '' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-2 py-6 text-center text-gray-500">No students are expected for this
                            event.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Signatures --}}
        <section class="mt-12 grid grid-cols-2 gap-12 text-sm" style="break-inside: avoid">
            <div>
                <div class="text-gray-500">Prepared by:</div>
                <div class="mt-10 border-t border-gray-800 pt-1 font-semibold">{{ $event->creator?->name ?? '' }}</div>
                <div class="text-xs text-gray-500">Event organizer</div>
            </div>
            <div>
                <div class="text-gray-500">Noted by:</div>
                <div class="mt-10 border-t border-gray-800 pt-1">&nbsp;</div>
                <div class="text-xs text-gray-500">Adviser / Coordinator</div>
            </div>
        </section>

        <footer class="mt-8 border-t border-gray-200 pt-2 text-[10px] text-gray-400">
            Generated by CampusEvents on {{ now()->format('F j, Y g:i A') }}. Attendance was recorded with one-time QR
            codes.
        </footer>
    </main>
</body>

</html>
