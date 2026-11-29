<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad para todas las respuestas del sistema (RNF-03).
 *
 * Reducen el impacto de ataques habituales sobre el navegador del cajero o
 * del vendedor sin cambiar el funcionamiento de la aplicacion.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // 1) Anti-clickjacking en mostrador: impide incrustar el POS/Caja en un iframe ajeno
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // 2) Anti-MIME sniffing: obliga al navegador a respetar el Content-Type declarado
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // 3) Privacidad de URL: no filtra rutas ni IDs internos al navegar fuera
        $response->headers->set('Referrer-Policy', 'same-origin');

        // 4) Bloqueo de hardware innecesario: deshabilita camara, microfono y GPS
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // 5) Anti-cache autenticado: al cerrar sesion, el boton "Atras" no muestra ventas ni clientes
        if ($request->user()) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        return $response;
    }
}
