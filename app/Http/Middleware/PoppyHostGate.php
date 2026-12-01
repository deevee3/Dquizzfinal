<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Poppy host gate: only dquizz.glenride.com speaks as the Company.
 * The same app also serves app.dvaughnhouse.com; that host must
 * never serve poppy.json or any Poppy endpoint (Poppy §3.1: the
 * document speaks for the host that serves it).
 */
class PoppyHostGate
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->getHost() !== 'dquizz.glenride.com') {
            return response()->json(['error' => 'not_found'], 404);
        }

        return $next($request);
    }
}
