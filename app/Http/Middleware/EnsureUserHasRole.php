<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response|JsonResponse
    {
        if ($request->user()?->role?->value !== $role) {
            return response()->json([
                'message' => __('messages.forbidden'),
            ], 403);
        }

        return $next($request);
    }
}
