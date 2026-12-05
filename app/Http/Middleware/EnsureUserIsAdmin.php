<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Les utilisateurs authentifiés peuvent consulter, seul l'admin peut modifier.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isAdmin()) {
            abort(403, 'Cette action est réservée à l’administrateur.');
        }

        return $next($request);
    }
}
