<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsBlogManager
{
    /**
     * Ensure the authenticated user is an Administrator or Blog Editor.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->canManageBlogs()) {
            abort(403, 'Unauthorized. Blog management access required.');
        }

        return $next($request);
    }
}
