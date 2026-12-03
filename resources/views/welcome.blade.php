<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#800000">
    <meta name="description"
        content="QR attendance for seminars, assemblies and org activities at the Polytechnic University of the Philippines, Calauan Campus.">

    <title>CampusEvents | PUP Calauan Campus</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700|source-serif-4:600,700&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-white font-sans text-gray-900 antialiased">

    {{-- Top bar --}}
    <header class="border-b-4 border-gold-400 bg-maroon-700">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <x-application-logo class="h-10 w-10" />
                <span class="leading-tight">
                    <span class="block font-bold text-white">CampusEvents</span>
                    <span class="block text-[11px] text-gold-300">PUP Calauan Campus</span>
                </span>
            </a>

            <nav class="flex items-center gap-4 text-sm sm:gap-6">
                <a href="#who-its-for" class="hidden text-maroon-100 hover:text-white sm:inline">Who it is for</a>
                <a href="#how-it-works" class="hidden text-maroon-100 hover:text-white sm:inline">How it works</a>
                <a href="{{ route('login') }}" class="font-medium text-white hover:text-gold-300">Log in</a>
                <a href="{{ route('register') }}"
                    class="rounded-md bg-gold-400 px-4 py-2 font-semibold text-maroon-900 hover:bg-gold-300 focus:outline-none focus:ring-2 focus:ring-white">Register</a>
            </nav>
        </div>
    </header>

    {{-- Hero: text and buttons only, the photo is on the login and register pages --}}
    <section class="bg-maroon-900">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
            <h1 class="max-w-2xl font-display text-4xl font-bold leading-tight text-white sm:text-5xl lg:text-6xl">
                Attendance for PUP Calauan events, taken with your phone.
            </h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-maroon-100">
                Show your QR code at the entrance. Organizers see who came in as it happens, and you can check your own
                record anytime.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('login') }}"
                    class="rounded-md bg-gold-400 px-6 py-3 font-semibold text-maroon-900 hover:bg-gold-300 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-maroon-900">Log
                    in</a>
                <a href="{{ route('register') }}"
                    class="rounded-md border border-gold-400 px-6 py-3 font-semibold text-gold-300 hover:bg-maroon-800 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-maroon-900">Create
                    an account</a>
            </div>
        </div>
    </section>

    {{-- Who it is for --}}
    <section id="who-its-for" class="bg-white py-16">
        <div class="mx-auto max-w-6xl px-6 lg:px-8">
            <h2 class="font-display text-3xl font-semibold text-maroon-800">One system for the whole campus</h2>
            <p class="mt-2 max-w-2xl text-gray-600">What you see depends on your role.</p>

            <div class="mt-10 grid gap-10 md:grid-cols-3 md:gap-0 md:divide-x md:divide-maroon-100">
                <div class="md:pr-8">
                    <h3 class="font-display text-xl font-semibold text-maroon-700">Students</h3>
                    <p class="mt-3 leading-relaxed text-gray-700">
                        Register once with your student number, course and section. Open your QR code at the entrance,
                        then see which events you attended, came late to, or missed.
                    </p>
                </div>
                <div class="md:px-8">
                    <h3 class="font-display text-xl font-semibold text-maroon-700">Organizers</h3>
                    <p class="mt-3 leading-relaxed text-gray-700">
                        Create an event for specific courses, year levels or sections. Scan students in at the gate, add
                        gate staff, check someone in by hand when their phone dies, and download the attendance list as
                        a CSV file.
                    </p>
                </div>
                <div class="md:pl-8">
                    <h3 class="font-display text-xl font-semibold text-maroon-700">Admins</h3>
                    <p class="mt-3 leading-relaxed text-gray-700">
                        Manage accounts and roles, upload the student masterlist, and see every event and check-in
                        across the campus.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- How it works: a real sequence, so the numbers are meaningful --}}
    <section id="how-it-works" class="bg-gold-50 py-16">
        <div class="mx-auto max-w-6xl px-6 lg:px-8">
            <h2 class="font-display text-3xl font-semibold text-maroon-800">How it works</h2>

            <ol class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <li class="border-t-4 border-maroon-700 pt-4">
                    <div class="font-display text-5xl font-bold text-maroon-700">1</div>
                    <h3 class="mt-2 font-semibold text-maroon-900">Register</h3>
                    <p class="mt-1 leading-relaxed text-gray-700">
                        Sign up with your email, student number, course and section, then verify your email.
                    </p>
                </li>
                <li class="border-t-4 border-maroon-700 pt-4">
                    <div class="font-display text-5xl font-bold text-maroon-700">2</div>
                    <h3 class="mt-2 font-semibold text-maroon-900">Open your QR</h3>
                    <p class="mt-1 leading-relaxed text-gray-700">
                        Your code changes every 30 seconds and works only once, so a screenshot will not get anyone in.
                    </p>
                </li>
                <li class="border-t-4 border-maroon-700 pt-4">
                    <div class="font-display text-5xl font-bold text-maroon-700">3</div>
                    <h3 class="mt-2 font-semibold text-maroon-900">Get scanned</h3>
                    <p class="mt-1 leading-relaxed text-gray-700">
                        Gate staff scan your code. If you arrive after the grace period, you are marked late
                        automatically.
                    </p>
                </li>
                <li class="border-t-4 border-maroon-700 pt-4">
                    <div class="font-display text-5xl font-bold text-maroon-700">4</div>
                    <h3 class="mt-2 font-semibold text-maroon-900">Check your record</h3>
                    <p class="mt-1 leading-relaxed text-gray-700">
                        My Attendance lists every event you attended, were late to, or missed.
                    </p>
                </li>
            </ol>
        </div>
    </section>

    <footer class="bg-maroon-950 text-sm text-maroon-200">
        <div
            class="mx-auto flex max-w-6xl flex-col gap-2 px-6 py-6 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <span>Polytechnic University of the Philippines, Calauan Campus</span>
            <span class="text-gold-300">CampusEvents Attendance Monitoring System</span>
        </div>
    </footer>
</body>

</html>