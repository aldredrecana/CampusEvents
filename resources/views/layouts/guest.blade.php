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
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans text-gray-900 antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Left: campus photo with the PUP branding (hidden on phones) --}}
        <div class="relative hidden flex-col justify-between overflow-hidden bg-maroon-900 p-12 text-white lg:flex">
            <img src="{{ asset('images/pupcc.jpg') }}" alt=""
                class="absolute inset-0 h-full w-full object-cover" style="object-position: 50% 70%">
            <div class="absolute inset-0 bg-maroon-900/80"></div>

            <a href="{{ url('/') }}" class="relative flex items-center gap-3">
                <x-application-logo class="h-14 w-14" />
                <div>
                    <div class="text-lg font-bold">CampusEvents</div>
                    <div class="text-sm text-gold-300">PUP Calauan Campus</div>
                </div>
            </a>

            <div class="relative">
                <h1 class="font-display text-4xl font-bold leading-tight">
                    QR attendance for seminars, assemblies, and org activities.
                </h1>
                <p class="mt-4 max-w-md text-maroon-100">
                    Show your QR at the entrance. No more paper sheets, and your attendance history is always one tap
                    away.
                </p>
            </div>

            <p class="relative text-xs text-maroon-200">Polytechnic University of the Philippines</p>
        </div>

        {{-- Right: the form --}}
        <div class="relative flex flex-col items-center justify-center overflow-hidden bg-gray-50 px-6 py-10">
            {{-- Soft maroon glow behind the card --}}
            <div
                class="pointer-events-none absolute -top-32 left-1/2 h-96 w-96 -translate-x-1/2 rounded-full bg-maroon-200/40 blur-3xl">
            </div>

            {{-- Brand header for phones and tablets (the photo panel is hidden there) --}}
            <a href="{{ url('/') }}" class="relative mb-6 flex flex-col items-center text-center lg:hidden">
                <x-application-logo class="h-16 w-16" />
                <span class="mt-3 text-xl font-bold text-maroon-700">CampusEvents</span>
                <span
                    class="mt-1 rounded-full bg-maroon-50 px-3 py-0.5 text-xs font-bold uppercase tracking-wider text-maroon-700">PUP
                    Calauan Campus</span>
            </a>

            <div
                class="relative w-full rounded-2xl border border-gray-200 bg-white px-6 py-8 shadow-xl shadow-gray-200/60 sm:max-w-md sm:px-8">
                {{ $slot }}
            </div>

            <a href="{{ url('/') }}"
                class="relative mt-6 inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-maroon-700">
                <x-icon name="back" class="h-4 w-4" /> Back to the home page
            </a>
        </div>
    </div>
</body>

</html>
