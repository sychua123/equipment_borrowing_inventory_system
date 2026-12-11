<?php

// Author: Lai Chee Kit
// Module 4: only other modules that know the shared key may call our web service

namespace App\Http\Middleware;

use App\Support\Ifa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyModuleApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $sent = (string) $request->header('X-API-KEY', '');

        $requestId = $request->input('requestID')
            ?? $request->query('requestID');

        $configuredKey = (string) config('module4.api_key');

        if (
            $configuredKey === ''
            || ! hash_equals($configuredKey, $sent)
        ) {
            return Ifa::fail(
                $requestId,
                'Invalid or missing API key.',
                401
            );
        }

        return $next($request);
    }
}
