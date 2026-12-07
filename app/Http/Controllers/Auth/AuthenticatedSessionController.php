<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    // Each role has its own login page (route name of each page)
    public const LOGIN_ROUTES = [
        'student' => 'login',
        'organizer' => 'organizer.login',
        'admin' => 'admin.login',
    ];

    /**
     * Display the login view for this portal (student, organizer or admin).
     */
    public function create(Request $request): View
    {
        return view('auth.login', ['portal' => $this->portal($request)]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate($this->portal($request));

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $role = $request->user()?->role;

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // Back to the login page of their own role
        return redirect()->route(self::LOGIN_ROUTES[$role] ?? 'login');
    }

    // Which login page this is. /login has no portal set, so it is the student page.
    private function portal(Request $request): string
    {
        $portal = $request->route('portal', 'student');

        return array_key_exists($portal, self::LOGIN_ROUTES) ? $portal : 'student';
    }
}
