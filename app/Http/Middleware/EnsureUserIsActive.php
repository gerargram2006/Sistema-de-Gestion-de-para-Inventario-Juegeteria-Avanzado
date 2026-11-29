<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesion de un usuario que fue desactivado mientras estaba
 * conectado, para que la baja tenga efecto inmediato.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Si el admin desactivo la cuenta mientras trabajaba, intercepta su siguiente clic,
        // cierra la sesion, invalida datos, regenera el token CSRF y lo expulsa al login.
        if ($user && ! $user->estaActivo()) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => trans('auth.inactive')]);
        }

        return $next($request);
    }
}
