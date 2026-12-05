<x-app-layout>
    <x-slot name="header">
        <h2>Student masterlist</h2>
        <p class="mt-1 text-sm text-gray-500">The official student list from the registrar. Used to check who can
            register.</p>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-5 px-4 sm:px-6 lg:px-8">
        @if (session('success'))
            <x-alert>{{ session('success') }}</x-alert>
        @endif

        @if (session('import_error_count'))
            <div class="rounded-xl border border-gold-300 bg-gold-50 p-4 text-sm">
                <p class="font-semibold text-maroon-800">{{ session('import_error_count') }} row(s) were skipped:</p>
                <ul class="ms-5 mt-1 list-disc text-gray-700">
                    @foreach (session('import_errors', []) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-3 gap-3 lg:gap-4">
            @foreach ([['In masterlist', $total, 'text-gray-900'], ['Registered', $registered, 'text-green-700'], ['Not yet registered', $total - $registered, 'text-amber-600']] as [$label, $value, $color])
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <div class="text-sm font-medium text-gray-500">{{ $label }}</div>
                    <div class="mt-1 text-3xl font-bold {{ $color }}">{{ number_format($value) }}</div>
                </div>
            @endforeach
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            {{-- Import --}}
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-2">
                <h3 class="font-semibold text-gray-900">Import CSV</h3>
                <p class="mt-1 text-sm text-gray-600">Columns: student_number, last_name, first_name, course,
                    year_level,
                    section. Existing student numbers are updated, new ones are added.</p>

                <form method="POST" action="{{ route('admin.masterlist.import') }}" enctype="multipart/form-data"
                    class="mt-4 space-y-3">
                    @csrf
                    <input type="file" name="file" accept=".csv,text/csv" required
                        class="block w-full rounded-lg border border-dashed border-gray-300 bg-gray-50 p-3 text-sm file:me-3 file:rounded-lg file:border-0 file:bg-maroon-700 file:px-4 file:py-2 file:font-semibold file:text-white hover:file:bg-maroon-800">
                    <label class="flex items-start gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="sync_users" value="1" checked
                            class="mt-0.5 rounded border-gray-300 text-maroon-700 focus:ring-maroon-600">
                        Also update the program, year and section of students who already registered
                    </label>
                    <x-input-error :messages="$errors->get('file')" />
                    <div class="flex flex-wrap items-center gap-3">
                        <x-primary-button><x-icon name="download" class="h-4 w-4 rotate-180" />
                            Import</x-primary-button>
                        <a href="{{ route('admin.masterlist.template') }}"
                            class="text-sm font-semibold text-maroon-700 hover:underline">Download template</a>
                    </div>
                </form>
            </div>

            {{-- Registration check status --}}
            <div
                class="{{ config('campus.require_masterlist') ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-white' }} rounded-xl border p-5 shadow-sm">
                <h3 class="font-semibold text-gray-900">Registration check</h3>
                @if (config('campus.require_masterlist'))
                    <p class="mt-2 text-sm font-semibold text-green-700">ON</p>
                    <p class="mt-1 text-sm text-gray-600">Only student numbers in this list can create an account.</p>
                @else
                    <p class="mt-2 text-sm font-semibold text-gray-700">OFF</p>
                    <p class="mt-1 text-sm text-gray-600">Anyone with a valid PUP student number can register. Set
                        <code class="rounded bg-gray-100 px-1">REQUIRE_MASTERLIST=true</code> to turn it on.
                    </p>
                @endif
            </div>
        </div>

        {{-- List --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-gray-200 p-4">
                <div class="relative min-w-0 flex-1">
                    <x-icon name="search"
                        class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input type="search" name="q" value="{{ $search }}"
                        placeholder="Search student number or name"
                        class="w-full rounded-lg border-gray-200 bg-gray-50 pl-9 text-sm focus:border-maroon-600 focus:ring-maroon-600">
                </div>
                <span class="text-xs font-medium text-gray-500">{{ $students->total() }}
                    {{ Str::plural('student', $students->total()) }}</span>
            </form>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead
                        class="border-b border-gray-200 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Student no.</th>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Program</th>
                            <th class="px-4 py-3">Account</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($students as $s)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $s->student_number }}</td>
                                <td class="px-4 py-3 font-semibold text-gray-900">{{ $s->last_name }},
                                    {{ $s->first_name }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $s->course }}
                                    {{ $s->year_level }}-{{ $s->section }}</td>
                                <td class="px-4 py-3">
                                    @if ($s->user)
                                        <span
                                            class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800 ring-1 ring-inset ring-green-600/20">Registered</span>
                                    @else
                                        <span
                                            class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 ring-1 ring-inset ring-gray-500/20">Not
                                            yet</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-gray-500">No students yet. Import
                                    the registrar's CSV above.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div>{{ $students->links() }}</div>
    </div>
</x-app-layout>
