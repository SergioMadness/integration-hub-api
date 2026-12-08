<?php

declare(strict_types=1);

namespace professionalweb\IntegrationHub\IntegrationHub\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpFoundation\Response;

class CorsMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('OPTIONS')) {
            app(Router::class)->options($request->path(), static function (): Response {
                return response('', 200);
            });
        }

        /** @var Response $response */
        $response = $next($request);

        $response->headers->add([
            'Access-Control-Allow-Methods'  => 'HEAD, GET, POST, PUT, PATCH, DELETE',
            'Access-Control-Allow-Headers'  => $request->header('Access-Control-Request-Headers', '*'),
            'Access-Control-Allow-Origin'   => '*',
            'access-control-expose-headers' => '*',
        ]);

        return $response;
    }
}
