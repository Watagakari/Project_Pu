<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanTokenN8n
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.n8n.service_token');
        $received = (string) $request->bearerToken();

        abort_unless($expected !== '' && $received !== '' && hash_equals($expected, $received), 401);

        return $next($request);
    }
}
