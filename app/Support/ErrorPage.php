<?php

namespace App\Support;

use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Apoyo de las páginas de error (resources/views/errors, layouts/error). No usa sesión, base de
 * datos ni build: una página de error debe poder mostrarse aunque eso sea justo lo que falló.
 */
final class ErrorPage
{
    /**
     * Destino de "Intentar de nuevo". Vacío = recargar la misma dirección. Si la petición enviaba
     * un formulario, su dirección puede no abrirse con GET (405): se regresa a la página del
     * formulario, y solo si es de este mismo sitio.
     */
    public static function retryUrl(): string
    {
        $request = request();

        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return '';
        }

        $referer = (string) $request->headers->get('referer');

        return str_starts_with($referer, $request->getSchemeAndHttpHost().'/') ? $referer : url('/');
    }

    /** Texto de espera a partir de la cabecera Retry-After (en segundos), o null si no viene. */
    public static function waitText(?Throwable $exception): ?string
    {
        $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];
        $seconds = (int) ($headers['Retry-After'] ?? 0);

        if ($seconds <= 0) {
            return null;
        }

        if ($seconds < 60) {
            return $seconds.' '.($seconds === 1 ? 'segundo' : 'segundos');
        }

        $minutes = (int) ceil($seconds / 60);

        return $minutes.' '.($minutes === 1 ? 'minuto' : 'minutos');
    }
}
