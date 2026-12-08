<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Registro, inicio y cierre de sesión (sin paquetes extra) */
class AuthController extends Controller
{
    private const MESSAGES = [
        'name.required' => 'Escribe tu nombre.',
        'name.max' => 'El nombre es muy largo.',
        'email.required' => 'Escribe tu correo.',
        'email.email' => 'Ese correo no es válido.',
        'email.unique' => 'Ya hay una cuenta con ese correo.',
        'password.required' => 'Escribe una contraseña.',
        'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        'password.confirmed' => 'Las contraseñas no coinciden.',
    ];

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], self::MESSAGES);

        $user = User::create($data); // la contraseña se guarda encriptada (cast "hashed")

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('favorites.index')
            ->with('status', '¡Bienvenido, ' . $user->name . '! Marca tus equipos con la estrella para seguirlos.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], self::MESSAGES);

        // Máximo 5 intentos seguidos por correo + IP
        $key = Str::lower($request->input('email')) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos. Prueba de nuevo en ' . RateLimiter::availableIn($key) . ' segundos.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña no son correctos.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('fixtures.index'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('fixtures.index');
    }
}
