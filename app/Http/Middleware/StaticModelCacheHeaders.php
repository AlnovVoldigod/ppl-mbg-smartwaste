<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaticModelCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (str_starts_with($request->path(), 'models/') && str_ends_with($request->path(), '.glb')) {
            $response->headers->set('Cache-Control', 'public, max-age=604800');
            if (!$response->headers->has('Content-Type') || $response->headers->get('Content-Type') === 'application/octet-stream') {
                $response->headers->set('Content-Type', 'model/gltf-binary');
            }
        }

        return $response;
    }
}
