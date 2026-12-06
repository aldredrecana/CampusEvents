<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#800000">

    <title>{{ config('app.name', 'CampusEvents') }}</title>

    <link rel="icon" type="image/png" href="{{ asset('images/pup-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    {{-- Fraunces = warm, academic serif for headings. Plus Jakarta Sans = clean, friendly text for forms. --}}
    <link
        href="https://fonts.bunny.net/css?family=fraunces:600,700,800|plus-jakarta-sans:400,500,600,700&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-body text-gray-900 antialiased">
    {{-- One organic blob shape, reused for the decorations below --}}
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <defs>
            <symbol id="auth-blob" viewBox="-100 -100 200 200">
                <path
                    d="M44.7,-52.2C57.2,-41.6,66.1,-27.3,69.8,-11.3C73.5,4.7,72,22.4,62.9,35.1C53.8,47.8,37.1,55.5,20.4,61.2C3.7,66.9,-13,70.6,-28.1,66C-43.2,61.4,-56.7,48.5,-64.4,33C-72.1,17.5,-74,-0.6,-68.6,-15.7C-63.2,-30.8,-50.5,-42.9,-37,-53.3C-23.5,-63.7,-9.2,-72.4,3.7,-77.3C16.6,-82.2,32.2,-62.8,44.7,-52.2Z"
                    fill="currentColor" />
            </symbol>
        </defs>
    </svg>

    <div class="relative isolate min-h-screen overflow-hidden bg-maroon-900">
        {{-- Campus photo, tinted maroon, with a warm gold glow like a sunset --}}
        <img src="{{ asset('images/pupcc.jpg') }}" alt=""
            class="absolute inset-0 -z-20 h-full w-full object-cover" style="object-position: 50% 70%"
            fetchpriority="high">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-maroon-950/90 via-maroon-800/75 to-maroon-700/60">
        </div>
        <div class="absolute inset-0 -z-10"
            style="background: radial-gradient(60% 50% at 8% 100%, rgba(252,196,25,.35), transparent 70%)"></div>

        <div class="grid min-h-screen lg:grid-cols-12">
            {{-- Left: PUP branding over the photo (desktop only) --}}
            <div class="relative hidden flex-col justify-between p-10 text-white lg:col-span-5 lg:flex xl:p-14">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <x-application-logo class="h-14 w-14" />
                    <div>
                        <div class="font-heading text-xl font-bold leading-tight">CampusEvents</div>
                        <div class="text-sm font-semibold text-gold-300">PUP Calauan Campus</div>
                    </div>
                </a>

                <div class="max-w-md pb-6">
                    <span class="mb-5 block h-1 w-14 rounded-full bg-gold-400"></span>
                    <h1 class="font-heading text-4xl font-bold leading-[1.1] xl:text-5xl">
                        QR attendance for seminars, assemblies, and org activities.
                    </h1>
                    <p class="mt-5 text-base leading-relaxed text-maroon-100">
                        Show your QR at the entrance. No more paper sheets, and your attendance history is always
                        one tap away.
                    </p>
                </div>

                <p class="text-xs font-medium tracking-wide text-maroon-200">Polytechnic University of the Philippines
                </p>
            </div>

            {{-- Right: the form on a white blob --}}
            <div
                class="relative flex flex-col items-center justify-center px-4 py-8 sm:px-6 lg:col-span-7 lg:px-10 lg:py-12">
                {{-- The big white blob with a wavy left edge (desktop) --}}
                <svg class="pointer-events-none absolute inset-y-0 -left-14 -z-10 hidden h-full w-[calc(100%+3.5rem)] text-white drop-shadow-2xl lg:block"
                    viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    <path fill="currentColor"
                        d="M100 0H17C8 9 20 19 12 31C4 43 19 53 11 66C5 77 15 88 7 100H100Z" />
                </svg>

                {{-- Little floating blobs that break the edge, like the reference --}}
                <svg class="pointer-events-none absolute -left-10 top-[16%] hidden h-14 w-14 rotate-12 text-white/90 lg:block"
                    aria-hidden="true">
                    <use href="#auth-blob" />
                </svg>
                <svg class="pointer-events-none absolute -left-24 top-[58%] hidden h-24 w-24 -rotate-12 text-gold-400/80 lg:block"
                    aria-hidden="true">
                    <use href="#auth-blob" />
                </svg>

                {{-- Corner blobs on the white panel --}}
                <svg class="pointer-events-none absolute -right-16 -top-16 hidden h-56 w-56 rotate-45 text-maroon-700 lg:block"
                    aria-hidden="true">
                    <use href="#auth-blob" />
                </svg>
                <svg class="pointer-events-none absolute -bottom-20 -right-12 hidden h-64 w-64 -rotate-12 text-gold-400 lg:block"
                    aria-hidden="true">
                    <use href="#auth-blob" />
                </svg>
                <svg class="pointer-events-none absolute -bottom-10 -right-24 hidden h-48 w-48 rotate-12 text-maroon-800/90 lg:block"
                    aria-hidden="true">
                    <use href="#auth-blob" />
                </svg>

                {{-- Brand header for phones and tablets (the left panel is hidden there) --}}
                <a href="{{ url('/') }}" class="relative mb-5 flex flex-col items-center text-center lg:hidden">
                    <x-application-logo class="h-16 w-16" />
                    <span class="mt-3 font-heading text-2xl font-bold text-white">CampusEvents</span>
                    <span
                        class="mt-1 rounded-full bg-gold-400 px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-maroon-900">PUP
                        Calauan Campus</span>
                </a>

                <div
                    class="auth-card auth-form relative w-full rounded-3xl bg-white px-6 py-8 shadow-2xl shadow-maroon-950/40 sm:max-w-md sm:px-8 lg:bg-transparent lg:shadow-none">
                    {{ $slot }}
                </div>

                <a href="{{ url('/') }}"
                    class="relative mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-maroon-100 hover:text-white lg:text-gray-500 lg:hover:text-maroon-700">
                    <x-icon name="back" class="h-4 w-4" /> Back to the home page
                </a>
            </div>
        </div>
    </div>
</body>

</html>