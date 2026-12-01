<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        $response = $next($request);

        $durationMs = round((microtime(true) - $start) * 1000, 2);

        Log::info('API request', [
            'method' => $request->method(),
            'url' => $this->sanitizeUrl($request),
            'user_id' => $request->user()?->id ?? 'guest',
            'status' => $response->getStatusCode(),
            'duration_ms' => $durationMs,
        ]);

        return $response;
    }

    private function sanitizeUrl(Request $request): string
    {
        $sensitive = ['password', 'password_confirmation', 'token', 'access_token', 'api_token', 'refresh_token'];

        $query = $request->query();

        foreach ($sensitive as $key) {
            if (array_key_exists($key, $query)) {
                $query[$key] = '***';
            }
        }

        $url = $request->url();

        return $query === [] ? $url : $url . '?' . http_build_query($query);
    }
}
