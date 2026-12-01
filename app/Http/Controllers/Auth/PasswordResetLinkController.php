<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Muestra la vista para solicitar el enlace de restablecimiento de contraseña.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Genera el token y registra el enlace de recuperación (en storage/logs/laravel.log con MAIL_MAILER=log).
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Verifica que el usuario exista, esté activo y tenga rol de administrador
        $user = User::where('email', $request->email)->first();
        if ($user && ! $user->estaActivo()) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('passwords.user')]);
        }

        if ($user && ! $user->esAdministrador()) {
            return back()->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Esta función es solamente para el administrador. Si eres trabajador, solicita un código de un solo uso al administrador.',
                ]);
        }

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status == Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withInput($request->only('email'))
                ->withErrors(['email' => __($status)]);
    }
}
