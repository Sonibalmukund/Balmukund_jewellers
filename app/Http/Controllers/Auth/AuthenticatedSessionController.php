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
    public function createAdmin(): View
    {
        return view('auth.login', ['portal' => 'admin']);
    }

    public function storeAdmin(LoginRequest $request): RedirectResponse
    {
        return $this->store($request, 'admin');
    }

    public function createCustomer(): View
    {
        return view('auth.login', ['portal' => 'customer']);
    }

    public function storeCustomer(LoginRequest $request): RedirectResponse
    {
        return $this->store($request, 'customer');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $portal = $request->user()?->role === 'customer' ? 'customer' : 'admin';

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route("{$portal}.login");
    }

    private function store(LoginRequest $request, string $portal): RedirectResponse
    {
        $request->authenticate($portal);
        $request->session()->regenerate();
        $request->user()->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        return redirect()->intended(route("{$portal}.dashboard", absolute: false));
    }
}
