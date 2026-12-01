<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAffiliation
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Para evitar um loop infinito
        if ($request->route()->getName() === 'filament.app.pages.request-access') {
            return $next($request);
        }

        if (
            str_starts_with($request->route()->getName(), 'filament.app.pages') &&
            auth()->check() && !auth()->user()->affiliate
        ) {
            return redirect()->route('filament.app.pages.request-access');
        }

        return $next($request);
    }
}
