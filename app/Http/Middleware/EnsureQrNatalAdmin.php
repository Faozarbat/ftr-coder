<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureQrNatalAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->get('qrnatal_admin')) {
            return redirect()->route('qrnatal.admin.index');
        }

        return $next($request);
    }
}
