<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDrawAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('draw_auth')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => 'Sesi login habis. Muat ulang halaman.'], 401);
        }

        $to = str_contains($request->path(), '/admin') ? 'admin' : 'kontrol';

        return redirect()->route('draw.login', ['to' => $to]);
    }
}
