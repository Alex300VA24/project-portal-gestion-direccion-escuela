<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $r)
    {
        $c = $r->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 'active' => true impide iniciar sesión a cuentas desactivadas.
        if (! Auth::attempt(['email' => $c['email'], 'password' => $c['password'], 'active' => true], $r->boolean('remember'))) {
            return back()->withInput($r->only('email'))
                ->withErrors(['email' => 'Credenciales incorrectas o cuenta desactivada.']);
        }

        $r->session()->regenerate();

        return redirect()->route('home');
    }

    public function destroy(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
