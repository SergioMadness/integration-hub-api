<?php

declare(strict_types=1);

namespace professionalweb\IntegrationHub\IntegrationHub\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->bearerToken();
        $client = $key ? DB::table('api_clients')->select('id', 'owner_id')
            ->where('key', $key)->first() : null;
        abort_unless($client, 401);
        $request->attributes->set('application', $client);
        $request->attributes->set('ihub.requires-owned-flow', true);

        return $next($request);
    }
}
