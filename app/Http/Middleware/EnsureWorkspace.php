<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Gives every visitor a private workspace in their session, so no account is needed. */
class EnsureWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('workspace_id')) {
            $request->session()->put('workspace_id', (string) Str::uuid());
        }

        return $next($request);
    }
}
