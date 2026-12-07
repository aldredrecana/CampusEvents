@php
    $user = Auth::user();
    $role = $user->role;

    // [label, route, active patterns, icon, show in phone bottom bar]
    $eventPages = [
        'events.index',
        'events.show',
        'events.create',
        'events.edit',
        'events.scan',
        'events.attendees',
        'events.staff',
    ];
    $links = [
        [
            $role === 'student' ? 'Home' : 'Overview',
            'dashboard',
            ['dashboard'],
            $role === 'student' ? 'home' : 'overview',
            true,
        ],
    ];
    $links[] = ['Events', 'events.index', $eventPages, 'calendar', true];

    if ($role === 'student') {
        $links[] = ['My QR', 'my-qr', ['my-qr'], 'qr', true];
        $links[] = ['History', 'my-attendance', ['my-attendance'], 'history', true];
    } else {
        $links[] = ['Archived', 'events.archived', ['events.archived'], 'archive', $role === 'organizer'];
    }

    if ($role === 'admin') {
        $links[] = ['Users', 'admin.users.index', ['admin.users.*'], 'users', true];
        $links[] = ['Masterlist', 'admin.masterlist.index', ['admin.masterlist.*'], 'masterlist', true];
        $links[] = ['Activity log', 'admin.activity', ['admin.activity'], 'list', false];
    }

    // Profile for everyone (students upload their photo and print their ID sticker there)
    $links[] = ['Profile', 'profile.edit', ['profile.*'], 'user', $role === 'organizer'];

    // Breadcrumb: the name of the section you are in
    $section = 'Account';
    foreach ($links as [$label, $route, $patterns]) {
        if (request()->routeIs(...$patterns)) {
            $section = $label;
            break;
        }
    }

    // Philippine school year starts in August
    $ayStart = now()->month >= 8 ? now()->year : now()->year - 1;
    $roleLabel =
        ['admin' => 'Campus administrator', 'organizer' => 'Event organizer', 'student' => 'Student'][$role] ??
        ucfirst($role);
    $tabs = array_values(array_filter($links, fn($l) => $l[4]));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#800000">

    <title>{{ $section }} · CampusEvents</title>

    <link rel="icon" type="image/png" href="{{ asset('images/pup-logo.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    {{-- Fraunces = warm serif for headings and big numbers. Plus Jakarta Sans = clean text for everything else. --}}
    <link
        href="https://fonts.bunny.net/css?family=fraunces:600,700,800|plus-jakarta-sans:400,500,600,700,800&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Each browser tab remembers that you logged in there (sessionStorage is cleared when the tab closes).
         A closed and reopened tab, or a brand-new tab, is logged out and starts again at the home page. --}}
    <script>
        if (!sessionStorage.getItem('campusevents.tab')) {
            document.documentElement.style.visibility = 'hidden';
            fetch(@json(route('logout')), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': @json(csrf_token())
                },
                credentials: 'same-origin',
            }).finally(() => window.location.replace(@json(url('/'))));
        }
    </script>
</head>

<body class="bg-gold-50/60 font-body text-gray-900 antialiased">
    {{-- One organic blob shape, reused for the decorations --}}
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <defs>
            <symbol id="app-blob" viewBox="-100 -100 200 200">
                <path
                    d="M44.7,-52.2C57.2,-41.6,66.1,-27.3,69.8,-11.3C73.5,4.7,72,22.4,62.9,35.1C53.8,47.8,37.1,55.5,20.4,61.2C3.7,66.9,-13,70.6,-28.1,66C-43.2,61.4,-56.7,48.5,-64.4,33C-72.1,17.5,-74,-0.6,-68.6,-15.7C-63.2,-30.8,-50.5,-42.9,-37,-53.3C-23.5,-63.7,-9.2,-72.4,3.7,-77.3C16.6,-82.2,32.2,-62.8,44.7,-52.2Z"
                    fill="currentColor" />
            </symbol>
        </defs>
    </svg>

    {{-- Sidebar: computers and tablets --}}
    <aside
        class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col overflow-hidden bg-gradient-to-b from-maroon-800 via-maroon-900 to-maroon-950 text-white lg:flex">
        <svg class="pointer-events-none absolute -bottom-24 -left-20 h-72 w-72 rotate-12 text-gold-400/10"
            aria-hidden="true">
            <use href="#app-blob" />
        </svg>
        <svg class="pointer-events-none absolute -right-24 -top-16 h-56 w-56 -rotate-12 text-white/5"
            aria-hidden="true">
            <use href="#app-blob" />
        </svg>

        <a href="{{ route('dashboard') }}" class="relative flex items-center gap-3 px-6 py-6">
            <x-application-logo class="h-11 w-11" />
            <span class="leading-tight">
                <span class="block font-heading text-xl font-bold">CampusEvents</span>
                <span class="block text-[11px] font-bold uppercase tracking-wider text-gold-300">PUP Calauan</span>
            </span>
        </a>

        <nav class="relative flex-1 space-y-1.5 overflow-y-auto px-4">
            <div class="px-3 pb-2 pt-3 text-[11px] font-bold uppercase tracking-[0.18em] text-maroon-300">Workspace
            </div>
            @foreach ($links as [$label, $route, $patterns, $icon])
                @php $active = request()->routeIs(...$patterns); @endphp
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                    class="{{ $active ? 'bg-gold-400 font-bold text-maroon-900 shadow-lg shadow-black/20' : 'font-semibold text-maroon-100 hover:bg-white/10 hover:text-white' }} flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm transition">
                    <x-icon :name="$icon" />
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        {{-- Small reminder card --}}
        <div class="relative mx-4 mb-4 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
            <x-icon name="qr" class="h-6 w-6 text-gold-300" />
            <p class="mt-2 text-sm font-bold text-white">Less paper.<br>More campus moments.</p>
            <p class="mt-1 text-xs text-maroon-100">Attendance, simplified for every Iskolar ng Bayan.</p>
        </div>

        <div class="relative border-t border-white/10 px-5 py-4">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 hover:text-gold-300">
                @if ($user->photo_path)
                    <img src="{{ $user->photoUrl() }}" alt="" class="h-10 w-10 rounded-full object-cover ring-2 ring-gold-400">
                @else
                    <span
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-gold-400 font-heading font-bold text-maroon-900">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                @endif
                <span class="min-w-0">
                    <span class="block truncate text-sm font-bold">{{ $user->name }}</span>
                    <span class="block text-xs text-maroon-200">{{ $roleLabel }}</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}" onsubmit="window.CampusQr?.forget()" class="mt-3">
                @csrf
                <button class="flex items-center gap-2 text-sm font-semibold text-maroon-100 hover:text-gold-300">
                    <x-icon name="logout" class="h-4 w-4" /> Sign out
                </button>
            </form>
        </div>
    </aside>

    <div class="relative isolate flex min-h-screen flex-col overflow-x-clip lg:pl-64">
        {{-- Faint blobs in the background --}}
        <svg class="pointer-events-none absolute -right-32 -top-24 -z-10 h-[28rem] w-[28rem] rotate-12 text-gold-100/70"
            aria-hidden="true">
            <use href="#app-blob" />
        </svg>
        <svg class="pointer-events-none absolute -bottom-32 left-10 -z-10 hidden h-80 w-80 -rotate-12 text-maroon-50 lg:block"
            aria-hidden="true">
            <use href="#app-blob" />
        </svg>

        {{-- Top bar: phones --}}
        <header
            class="sticky top-0 z-20 flex h-14 items-center justify-between bg-gradient-to-r from-maroon-800 to-maroon-900 px-4 text-white shadow-md lg:hidden">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                <x-application-logo class="h-8 w-8" />
                <span class="font-heading text-lg font-bold">CampusEvents</span>
            </a>
            <div class="flex items-center gap-1">
                <a href="{{ route('profile.edit') }}" class="rounded-xl p-2 text-maroon-100 hover:bg-white/10"
                    aria-label="Profile"><x-icon name="user" /></a>
                <form method="POST" action="{{ route('logout') }}" onsubmit="window.CampusQr?.forget()">
                    @csrf
                    <button class="rounded-xl p-2 text-maroon-100 hover:bg-white/10" aria-label="Sign out">
                        <x-icon name="logout" />
                    </button>
                </form>
            </div>
        </header>

        {{-- Top bar: computers --}}
        <div
            class="sticky top-0 z-20 hidden h-16 items-center justify-between border-b border-maroon-100/70 bg-white/80 px-8 backdrop-blur lg:flex">
            <div class="text-sm text-gray-500">Workspace <span class="mx-1">/</span> <span
                    class="font-bold text-maroon-800">{{ $section }}</span></div>
            <div class="flex items-center gap-3 text-sm font-medium text-gray-500">
                <span
                    class="rounded-full bg-gold-100 px-3 py-1 text-xs font-bold text-maroon-800 ring-1 ring-gold-300">AY
                    {{ $ayStart }}-{{ $ayStart + 1 }}</span>
                {{ now()->format('F j, Y') }}
            </div>
        </div>

        <main class="flex-1 pb-28 lg:pb-12">
            @isset($header)
                <div class="app-header mx-auto max-w-6xl px-4 pb-8 pt-7 sm:px-6 lg:px-8 lg:pt-10">
                    {{ $header }}
                </div>
            @endisset

            {{ $slot }}
        </main>
    </div>

    {{-- Bottom tabs: phones (a floating maroon bar with a gold active tab) --}}
    <nav class="fixed inset-x-3 bottom-3 z-30 grid gap-1 rounded-2xl bg-maroon-900/95 p-1.5 shadow-2xl shadow-maroon-950/40 backdrop-blur lg:hidden"
        style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr)); margin-bottom: env(safe-area-inset-bottom);">
        @foreach ($tabs as [$label, $route, $patterns, $icon])
            @php $active = request()->routeIs(...$patterns); @endphp
            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                class="{{ $active ? 'bg-gold-400 text-maroon-900' : 'text-maroon-100' }} flex flex-col items-center gap-0.5 rounded-xl py-2 text-[11px] font-bold transition">
                <x-icon :name="$icon" />
                {{ $label }}
            </a>
        @endforeach
    </nav>
</body>

</html>