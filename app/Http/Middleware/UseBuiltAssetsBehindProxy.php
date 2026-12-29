<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the built assets to requests that come through a trusted proxy.
 *
 * The Vite dev server listens on this computer's loopback address only, so a
 * phone could not load the scripts that public/hot points to.
 */
class UseBuiltAssetsBehindProxy
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isFromTrustedProxy()) {
            // A path that never exists: Vite counts as not running.
            Vite::useHotFile(storage_path('framework/vite-disabled.hot'));
        }

        return $next($request);
    }
}
