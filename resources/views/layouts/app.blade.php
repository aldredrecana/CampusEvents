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
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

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

<body class="bg-gray-50 font-sans text-gray-900 antialiased">

    {{-- Sidebar: computers and tablets --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-gray-200 bg-white lg:flex">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-6 py-5">
            <x-application-logo class="h-10 w-10" />
            <span class="leading-tight">
                <span class="block font-bold text-maroon-700">CampusEvents</span>
                <span class="block text-xs font-medium uppercase tracking-wide text-gray-500">PUP Calauan</span>
            </span>
        </a>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3">
            <div class="px-3 pb-2 pt-3 text-xs font-semibold uppercase tracking-wider text-gray-400">Workspace</div>
            @foreach ($links as [$label, $route, $patterns, $icon])
                @php $active = request()->routeIs(...$patterns); @endphp
                <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                    class="{{ $active ? 'bg-maroon-50 text-maroon-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }} flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition">
                    <x-icon :name="$icon" />
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        {{-- Small reminder card --}}
        <div class="mx-4 mb-4 rounded-xl border border-gold-200 bg-gold-50 p-4">
            <x-icon name="qr" class="h-6 w-6 text-maroon-700" />
            <p class="mt-2 text-sm font-semibold text-gray-900">Less paper.<br>More campus moments.</p>
            <p class="mt-1 text-xs text-gray-600">Attendance, simplified for every Iskolar ng Bayan.</p>
        </div>

        <div class="border-t border-gray-200 px-6 py-4">
            <a href="{{ route('profile.edit') }}" class="block hover:text-maroon-700">
                <div class="truncate text-sm font-semibold text-gray-900">{{ $user->name }}</div>
                <div class="text-xs text-gray-500">{{ $roleLabel }}</div>
            </a>
            <form method="POST" action="{{ route('logout') }}" onsubmit="window.CampusQr?.forget()" class="mt-3">
                @csrf
                <button class="flex items-center gap-2 text-sm text-gray-600 hover:text-maroon-700">
                    <x-icon name="logout" class="h-4 w-4" /> Sign out
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-64">

        {{-- Top bar: phones --}}
        <header
            class="sticky top-0 z-20 flex h-14 items-center justify-between border-b border-gray-200 bg-white px-4 lg:hidden">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                <x-application-logo class="h-8 w-8" />
                <span class="font-bold text-maroon-700">CampusEvents</span>
            </a>
            <div class="flex items-center gap-1">
                <a href="{{ route('profile.edit') }}" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100"
                    aria-label="Profile"><x-icon name="user" /></a>
                <form method="POST" action="{{ route('logout') }}" onsubmit="window.CampusQr?.forget()">
                    @csrf
                    <button class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" aria-label="Sign out">
                        <x-icon name="logout" />
                    </button>
                </form>
            </div>
        </header>

        {{-- Top bar: computers --}}
        <div class="hidden h-14 items-center justify-between border-b border-gray-200 bg-white px-8 lg:flex">
            <div class="text-sm text-gray-500">Workspace <span class="mx-1">/</span> <span
                    class="font-medium text-gray-900">{{ $section }}</span></div>
            <div class="flex items-center gap-3 text-sm text-gray-500">
                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">AY
                    {{ $ayStart }}-{{ $ayStart + 1 }}</span>
                {{ now()->format('F j, Y') }}
            </div>
        </div>

        <main class="flex-1 pb-28 lg:pb-12">
            @isset($header)
                <div
                    class="mx-auto max-w-6xl px-4 pb-6 pt-6 sm:px-6 lg:px-8 lg:pt-8 [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:tracking-tight [&_h2]:text-gray-900 sm:[&_h2]:text-3xl">
                    {{ $header }}
                </div>
            @endisset

            {{ $slot }}
        </main>
    </div>

    {{-- Bottom tabs: phones --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 grid border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden"
        style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr));">
        @foreach ($tabs as [$label, $route, $patterns, $icon])
            @php $active = request()->routeIs(...$patterns); @endphp
            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                class="{{ $active ? 'text-maroon-700' : 'text-gray-500' }} flex flex-col items-center gap-1 py-2 text-xs font-medium">
                <span class="{{ $active ? 'bg-maroon-50' : '' }} rounded-full px-4 py-1"><x-icon
                        :name="$icon" /></span>
                {{ $label }}
            </a>
        @endforeach
    </nav>
</body>

</html>
