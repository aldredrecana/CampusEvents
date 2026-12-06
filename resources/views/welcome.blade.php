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
    {{-- Fraunces = warm, academic serif for headings. Plus Jakarta Sans = clean, friendly text. --}}
    <link
        href="https://fonts.bunny.net/css?family=fraunces:600,700,800|plus-jakarta-sans:400,500,600,700&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-white font-body text-gray-900 antialiased">

    {{-- Top bar --}}
    <header class="sticky top-0 z-30 border-b border-gray-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <x-application-logo class="h-10 w-10" />
                <span class="leading-tight">
                    <span class="block font-heading text-lg font-bold text-maroon-700">CampusEvents</span>
                    <span class="block text-xs font-semibold uppercase tracking-wide text-gray-500">PUP Calauan</span>
                </span>
            </a>
            <nav class="flex items-center gap-2 text-sm sm:gap-4">
                <a href="#how-it-works" class="hidden font-semibold text-gray-600 hover:text-gray-900 sm:inline">How
                    it works</a>
                <a href="{{ route('login') }}"
                    class="rounded-xl px-3 py-2 font-semibold text-gray-700 hover:bg-gray-100">Log in</a>
                <a href="{{ route('register') }}"
                    class="rounded-xl bg-maroon-700 px-4 py-2 font-bold text-white shadow-sm transition hover:bg-maroon-800">Register</a>
            </nav>
        </div>
    </header>

    {{-- Side tab (desktop), like the reference --}}
    <a href="{{ route('register') }}"
        class="fixed right-0 top-1/2 z-40 hidden -translate-y-1/2 rounded-l-xl bg-gold-400 px-2.5 py-5 text-xs font-bold uppercase tracking-widest text-maroon-900 shadow-lg transition hover:bg-gold-300 lg:block"
        style="writing-mode: vertical-rl">Register</a>

    {{-- Hero: campus photo with a maroon tint and a wavy white edge --}}
    <section class="relative isolate overflow-hidden bg-maroon-900 text-white">
        <img src="{{ asset('images/pup-campus.png') }}" alt=""
            class="absolute inset-0 -z-20 h-full w-full object-cover" style="object-position: 50% 60%"
            fetchpriority="high">
        <div class="absolute inset-0 -z-10 bg-maroon-800/65"></div>
        <div class="absolute inset-0 -z-10 bg-gradient-to-t from-maroon-950/90 via-maroon-950/25 to-transparent">
        </div>

        <div
            class="mx-auto grid max-w-6xl items-center gap-12 px-4 pb-32 pt-16 sm:px-6 lg:min-h-[41rem] lg:grid-cols-2 lg:px-8 lg:pb-40 lg:pt-20">
            <div>
                <span
                    class="inline-block rounded-full bg-gold-400 px-3 py-1 text-xs font-bold uppercase tracking-wider text-maroon-900">PUP
                    Calauan Campus</span>
                <h1 class="mt-5 font-heading text-5xl font-extrabold leading-[1.05] tracking-tight sm:text-6xl">
                    Your campus.<br><span class="text-gold-400">Every moment counted.</span>
                </h1>
                <p class="mt-6 max-w-lg text-lg leading-relaxed text-maroon-50">
                    QR attendance for seminars, assemblies and org activities. Show your code at the entrance, and
                    your record is always one tap away.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('login') }}"
                        class="rounded-xl bg-white px-7 py-3.5 font-bold text-maroon-700 shadow-lg shadow-black/20 transition hover:bg-maroon-50">Log
                        in</a>
                    <a href="{{ route('register') }}"
                        class="rounded-xl border-2 border-white/80 px-7 py-3.5 font-bold text-white transition hover:bg-white hover:text-maroon-700">Create
                        an account</a>
                </div>
                <p class="mt-5 text-sm text-maroon-100">Secure attendance, without the paperwork.</p>
            </div>

            {{-- Phone-style preview of the student pass --}}
            <div class="mx-auto w-full max-w-xs lg:justify-self-end">
                <div
                    class="rounded-[2rem] border border-white/50 bg-white p-4 text-gray-900 shadow-2xl shadow-black/30 lg:rotate-2">
                    <div class="text-sm text-gray-500">Hello, Iskolar 👋</div>
                    <div class="mt-3 rounded-2xl bg-maroon-700 p-4 text-white">
                        <div class="flex items-center gap-3">
                            <span class="rounded-xl bg-white/10 p-2"><x-icon name="qr"
                                    class="h-6 w-6 text-gold-300" /></span>
                            <div>
                                <div class="font-semibold">Your campus pass</div>
                                <div class="text-sm text-maroon-100">One QR. Every event.</div>
                            </div>
                        </div>
                        <div class="mt-4 rounded-xl bg-white py-2 text-center text-sm font-bold text-maroon-700">Show
                            My QR</div>
                    </div>
                    <div class="mt-3 rounded-2xl border border-gray-200 p-3">
                        <div class="text-xs font-bold uppercase text-maroon-700">Today</div>
                        <div class="text-sm font-semibold">Campus Leadership Summit</div>
                        <div class="mt-1 flex items-center gap-1.5 text-xs text-gray-500"><x-icon name="history"
                                class="h-3.5 w-3.5" />
                            Late after 9:15 AM</div>
                    </div>
                    <div
                        class="mt-3 flex items-center justify-between rounded-2xl border border-green-200 bg-green-50 p-3">
                        <div class="text-sm font-semibold text-green-800">Attendance recorded!</div>
                        <x-icon name="check" class="h-5 w-5 text-green-700" />
                    </div>
                </div>
            </div>
        </div>

        {{-- Wavy white edge (two layers, like the reference) --}}
        <svg class="absolute bottom-0 left-0 h-16 w-full text-white sm:h-28" viewBox="0 0 1440 120"
            preserveAspectRatio="none" aria-hidden="true">
            <path fill="currentColor" opacity=".4" d="M0 52C220 100 460 8 740 42C1020 76 1240 100 1440 44V120H0Z" />
            <path fill="currentColor" d="M0 78C240 118 500 40 780 70C1060 100 1260 104 1440 70V120H0Z" />
        </svg>
    </section>

    {{-- Who it is for --}}
    <section class="relative bg-white pb-20 pt-10">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <span class="mb-4 block h-1 w-14 rounded-full bg-gold-400"></span>
            <h2 class="font-heading text-3xl font-bold tracking-tight text-maroon-800 sm:text-4xl">One system for the
                whole campus.</h2>
            <p class="mt-2 text-lg text-gray-600">What you see depends on your role.</p>
            <div class="mt-10 grid gap-6 md:grid-cols-3">
                @foreach ([['qr', 'Students', 'Register once with your student number. Open your QR at the entrance, then see which events you attended, came late to, or missed.'], ['scan', 'Organizers', 'Create events for specific programs, years or sections. Scan students in, add gate staff, check someone in by hand, and export the list.'], ['users', 'Admins', 'Manage accounts and roles, upload the student masterlist, and see every event and check-in across the campus.']] as [$icon, $title, $text])
                    <div
                        class="group rounded-3xl border border-gray-200 bg-gray-50 p-7 transition duration-200 hover:-translate-y-1 hover:border-maroon-200 hover:bg-white hover:shadow-xl hover:shadow-maroon-900/10">
                        <span
                            class="inline-flex rounded-2xl bg-maroon-50 p-3 transition group-hover:bg-maroon-700"><x-icon
                                :name="$icon"
                                class="h-6 w-6 text-maroon-700 transition group-hover:text-gold-300" /></span>
                        <h3 class="mt-5 font-heading text-xl font-bold text-gray-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how-it-works" class="relative scroll-mt-16 bg-gray-50 pb-20 pt-24">
        {{-- Wavy top edge --}}
        <svg class="absolute left-0 top-0 h-10 w-full text-white sm:h-14" viewBox="0 0 1440 60"
            preserveAspectRatio="none" aria-hidden="true">
            <path fill="currentColor" d="M0 0H1440V18C1200 62 960 4 720 28C480 52 240 62 0 18Z" />
        </svg>

        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <span class="mb-4 block h-1 w-14 rounded-full bg-maroon-700"></span>
            <h2 class="font-heading text-3xl font-bold tracking-tight text-maroon-800 sm:text-4xl">How it works</h2>
            <ol class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([['Register', 'Sign up with your email, student number, program and section.'], ['Open your QR', 'Your code changes every 30 seconds and works only once, so screenshots will not work.'], ['Get scanned', 'Gate staff scan your code. After the grace period, you are marked late automatically.'], ['Check your record', 'History lists every event you attended, were late to, or missed.']] as $i => [$title, $text])
                    <li class="rounded-3xl border border-gray-200 bg-white p-6 shadow-sm">
                        <span
                            class="flex h-11 w-11 items-center justify-center rounded-full bg-maroon-700 font-heading text-lg font-bold text-white">{{ $i + 1 }}</span>
                        <h3 class="mt-5 font-heading text-lg font-bold text-gray-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Call to action --}}
    <section class="bg-gray-50 px-4 pb-20 sm:px-6 lg:px-8">
        <div
            class="relative mx-auto max-w-6xl overflow-hidden rounded-[2rem] bg-maroon-700 p-8 text-white shadow-xl shadow-maroon-900/20 sm:p-12">
            <svg class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 text-maroon-600/60"
                viewBox="-100 -100 200 200" aria-hidden="true">
                <path fill="currentColor"
                    d="M44.7,-52.2C57.2,-41.6,66.1,-27.3,69.8,-11.3C73.5,4.7,72,22.4,62.9,35.1C53.8,47.8,37.1,55.5,20.4,61.2C3.7,66.9,-13,70.6,-28.1,66C-43.2,61.4,-56.7,48.5,-64.4,33C-72.1,17.5,-74,-0.6,-68.6,-15.7C-63.2,-30.8,-50.5,-42.9,-37,-53.3C-23.5,-63.7,-9.2,-72.4,3.7,-77.3C16.6,-82.2,32.2,-62.8,44.7,-52.2Z" />
            </svg>
            <div class="relative">
                <div class="text-xs font-bold uppercase tracking-widest text-gold-300">Every check-in counts</div>
                <div class="mt-3 font-heading text-3xl font-bold sm:text-4xl">Goodbye, paper sheets.</div>
                <a href="{{ route('register') }}"
                    class="mt-7 inline-block rounded-xl bg-white px-7 py-3.5 font-bold text-maroon-700 shadow-lg shadow-black/10 transition hover:bg-maroon-50">Get
                    started</a>
            </div>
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