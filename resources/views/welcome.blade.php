<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#800000">
    <meta name="description"
        content="QR attendance for seminars, assemblies and org activities at the Polytechnic University of the Philippines, Calauan Campus.">

    <title>CampusEvents | PUP Calauan Campus</title>

    <link rel="icon" type="image/png" href="{{ asset('images/pup-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 font-sans text-gray-900 antialiased">

    {{-- Top bar --}}
    <header class="sticky top-0 z-20 border-b border-gray-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <x-application-logo class="h-10 w-10" />
                <span class="leading-tight">
                    <span class="block font-bold text-maroon-700">CampusEvents</span>
                    <span class="block text-xs font-medium uppercase tracking-wide text-gray-500">PUP Calauan</span>
                </span>
            </a>
            <nav class="flex items-center gap-2 text-sm sm:gap-4">
                <a href="#how-it-works" class="hidden font-medium text-gray-600 hover:text-gray-900 sm:inline">How it
                    works</a>
                <a href="{{ route('login') }}"
                    class="rounded-lg px-3 py-2 font-semibold text-gray-700 hover:bg-gray-100">Log in</a>
                <a href="{{ route('register') }}"
                    class="rounded-lg bg-maroon-700 px-4 py-2 font-semibold text-white shadow-sm hover:bg-maroon-800">Register</a>
            </nav>
        </div>
    </header>

    {{-- Hero --}}
    <section class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-14 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-20">
        <div>
            <span
                class="rounded-full bg-maroon-50 px-3 py-1 text-xs font-bold uppercase tracking-wider text-maroon-700">PUP
                Calauan Campus</span>
            <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-gray-900 sm:text-5xl">
                Your campus.<br><span class="text-maroon-700">Every moment counted.</span>
            </h1>
            <p class="mt-5 max-w-lg text-lg text-gray-600">
                QR attendance for seminars, assemblies and org activities. Show your code at the entrance, and your
                record is always one tap away.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('login') }}"
                    class="rounded-lg bg-maroon-700 px-6 py-3 font-semibold text-white shadow-sm hover:bg-maroon-800">Log
                    in</a>
                <a href="{{ route('register') }}"
                    class="rounded-lg border border-gray-200 bg-white px-6 py-3 font-semibold text-gray-700 hover:bg-gray-50">Create
                    an account</a>
            </div>
            <p class="mt-4 text-sm text-gray-500">Secure attendance, without the paperwork.</p>
        </div>

        {{-- Phone-style preview of the student pass --}}
        <div class="mx-auto w-full max-w-xs">
            <div class="rounded-[2rem] border border-gray-200 bg-white p-4 shadow-xl">
                <div class="text-sm text-gray-500">Hello, Iskolar 👋</div>
                <div class="mt-3 rounded-2xl bg-maroon-700 p-4 text-white">
                    <div class="flex items-center gap-3">
                        <span class="rounded-lg bg-white/10 p-2"><x-icon name="qr"
                                class="h-6 w-6 text-gold-300" /></span>
                        <div>
                            <div class="font-semibold">Your campus pass</div>
                            <div class="text-sm text-maroon-100">One QR. Every event.</div>
                        </div>
                    </div>
                    <div class="mt-4 rounded-lg bg-white py-2 text-center text-sm font-semibold text-maroon-700">Show My
                        QR</div>
                </div>
                <div class="mt-3 rounded-xl border border-gray-200 p-3">
                    <div class="text-xs font-bold uppercase text-maroon-700">Today</div>
                    <div class="text-sm font-semibold">Campus Leadership Summit</div>
                    <div class="mt-1 flex items-center gap-1.5 text-xs text-gray-500"><x-icon name="history"
                            class="h-3.5 w-3.5" />
                        Late after 9:15 AM</div>
                </div>
                <div class="mt-3 flex items-center justify-between rounded-xl border border-green-200 bg-green-50 p-3">
                    <div class="text-sm font-semibold text-green-800">Attendance recorded!</div>
                    <x-icon name="check" class="h-5 w-5 text-green-700" />
                </div>
            </div>
        </div>
    </section>

    {{-- Who it is for --}}
    <section class="border-y border-gray-200 bg-white py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900">One system for the whole campus.</h2>
            <p class="mt-2 text-gray-600">What you see depends on your role.</p>
            <div class="mt-8 grid gap-4 md:grid-cols-3">
                @foreach ([['qr', 'Students', 'Register once with your student number. Open your QR at the entrance, then see which events you attended, came late to, or missed.'], ['scan', 'Organizers', 'Create events for specific programs, years or sections. Scan students in, add gate staff, check someone in by hand, and export the list.'], ['users', 'Admins', 'Manage accounts and roles, upload the student masterlist, and see every event and check-in across the campus.']] as [$icon, $title, $text])
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-6">
                        <span class="inline-flex rounded-lg bg-maroon-50 p-2"><x-icon :name="$icon"
                                class="h-6 w-6 text-maroon-700" /></span>
                        <h3 class="mt-4 font-semibold text-gray-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how-it-works" class="py-16">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900">How it works</h2>
            <ol class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([['Register', 'Sign up with your email, student number, program and section.'], ['Open your QR', 'Your code changes every 30 seconds and works only once, so screenshots will not work.'], ['Get scanned', 'Gate staff scan your code. After the grace period, you are marked late automatically.'], ['Check your record', 'History lists every event you attended, were late to, or missed.']] as $i => [$title, $text])
                    <li class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                        <span
                            class="flex h-9 w-9 items-center justify-center rounded-full bg-maroon-700 font-bold text-white">{{ $i + 1 }}</span>
                        <h3 class="mt-4 font-semibold text-gray-900">{{ $title }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-gray-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Call to action --}}
    <section class="px-4 pb-16 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-6xl rounded-2xl bg-maroon-700 p-8 text-white sm:p-10">
            <div class="text-xs font-bold uppercase tracking-widest text-gold-300">Every check-in counts</div>
            <div class="mt-2 text-2xl font-bold sm:text-3xl">Goodbye, paper sheets.</div>
            <a href="{{ route('register') }}"
                class="mt-6 inline-block rounded-lg bg-white px-6 py-3 font-semibold text-maroon-700 hover:bg-maroon-50">Get
                started</a>
        </div>
    </section>

    <footer class="border-t border-gray-200 bg-white">
        <div
            class="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-gray-500 sm:flex-row sm:justify-between sm:px-6 lg:px-8">
            <span>Polytechnic University of the Philippines, Calauan Campus</span>
            <span>CampusEvents Attendance Monitoring System</span>
        </div>
    </footer>
</body>

</html>
