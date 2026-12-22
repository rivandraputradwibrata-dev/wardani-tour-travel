<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anti-cache untuk halaman HTML dinamis.
 *
 * Kenapa perlu: walau URL CSS/JS sudah diberi ?v=<hash>, browser HP bisa
 * tetap memakai HTML lama dari cache. HTML lama itu menunjuk ke URL CSS
 * lama, jadi tampilan tetap terlihat "tidak berubah" sampai cache HTML
 * kedaluwarsa. Dengan header no-store, HP selalu mengambil HTML baru ->
 * otomatis mendapat URL CSS dengan versi terbaru.
 *
 * Hanya menyentuh respons HTML (bukan PDF/gambar/unduhan/JSON).
 */
class NoCacheHtml
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (!$response instanceof \Symfony\Component\HttpFoundation\Response || !isset($response->headers)) {
            return $response;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        $isHtml = str_contains($contentType, 'text/html')
            || str_contains($contentType, 'application/xhtml+xml');

        if (!$isHtml) {
            return $response;
        }

        // Jangan ganggu file yang diunduh (attachment).
        if ($response->headers->has('Content-Disposition')) {
            return $response;
        }

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        $response->headers->remove('ETag');
        $response->headers->remove('Last-Modified');

        return $response;
    }
}
