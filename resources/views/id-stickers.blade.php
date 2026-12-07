{{-- Printable QR stickers for the back of the school ID (print on sticker paper, cut, stick) --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · CampusEvents</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: A4;
            margin: 10mm;
        }

        @media print {
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .sticker {
                break-inside: avoid;
            }
        }
    </style>
</head>

<body class="bg-gray-100 font-sans text-gray-900 antialiased print:bg-white">
    {{-- Toolbar (not printed) --}}
    <div class="sticky top-0 z-10 border-b border-gray-200 bg-white print:hidden">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <a href="{{ url()->previous() }}" class="text-sm font-semibold text-maroon-700 hover:underline">&larr;
                Back</a>

            @if (request()->routeIs('admin.id-stickers'))
                <form method="GET" class="flex flex-wrap items-center gap-2 text-sm">
                    <select name="course" class="rounded-lg border-gray-300 py-1.5 text-sm">
                        <option value="">All programs</option>
                        @foreach (config('campus.courses') as $c)
                            <option value="{{ $c }}" @selected(($filters['course'] ?? '') === $c)>{{ $c }}
                            </option>
                        @endforeach
                    </select>
                    <select name="year_level" class="rounded-lg border-gray-300 py-1.5 text-sm">
                        <option value="">All years</option>
                        @foreach ([1, 2, 3, 4] as $y)
                            <option value="{{ $y }}" @selected((int) ($filters['year_level'] ?? 0) === $y)>Year {{ $y }}
                            </option>
                        @endforeach
                    </select>
                    <input name="section" value="{{ $filters['section'] ?? '' }}" placeholder="Section"
                        class="w-20 rounded-lg border-gray-300 py-1.5 text-sm">
                    <button class="rounded-lg border border-gray-300 px-3 py-1.5 font-semibold">Filter</button>
                </form>
            @endif

            <button onclick="window.print()"
                class="rounded-lg bg-maroon-700 px-4 py-2 text-sm font-semibold text-white hover:bg-maroon-800">Print
                stickers</button>
        </div>
    </div>

    <main class="mx-auto my-6 max-w-4xl bg-white p-6 shadow-sm print:my-0 print:max-w-none print:p-0 print:shadow-none">
        <p class="mb-4 text-sm text-gray-600 print:hidden">
            {{ $stickers->count() }} {{ Str::plural('sticker', $stickers->count()) }}. Print on sticker paper, cut along
            the
            dotted lines, and stick one on the back of the school ID.
        </p>

        <div class="grid grid-cols-3 gap-3 sm:grid-cols-4">
            @forelse ($stickers as $s)
                <div
                    class="sticker flex flex-col items-center rounded-lg border border-dashed border-gray-400 p-2 text-center">
                    <canvas data-code="{{ $s['code'] }}" class="h-auto w-full max-w-[30mm]"></canvas>
                    <div class="mt-1 w-full truncate text-[10px] font-bold leading-tight">{{ $s['name'] }}</div>
                    <div class="font-mono text-[9px] leading-tight">{{ $s['number'] }}</div>
                    <div class="text-[8px] uppercase tracking-wide text-maroon-700">CampusEvents ID</div>
                </div>
            @empty
                <p class="col-span-full py-10 text-center text-sm text-gray-500">No students found.</p>
            @endforelse
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('canvas[data-code]').forEach((canvas) => {
                window.QRCode.toCanvas(canvas, canvas.dataset.code, {
                    width: 160,
                    margin: 1,
                    errorCorrectionLevel: 'M'
                });
            });
        });
    </script>
</body>

</html>
