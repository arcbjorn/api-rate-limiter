<?php

namespace Arcbjorn\RateLimiter\Middleware;

use Closure;
use Arcbjorn\RateLimiter\RateLimiter;

class ThrottleRequests
{
    protected $limiter;

    public function __construct(RateLimiter $limiter)
    {
        $this->limiter = $limiter;
    }

    public function handle($request, Closure $next, $maxAttempts = 60, $decayMinutes = 1)
    {
        $key = $this->resolveRequestSignature($request);

        $result = $this->limiter->attempt($key, $maxAttempts, $decayMinutes);

        if (!$result['allowed']) {
            return response()->json([
                'message' => 'Too Many Requests',
                'retry_after' => $result['retryAfter']
            ], 429)->header('Retry-After', $result['retryAfter']);
        }

        $response = $next($request);

        return $response->withHeaders([
            'X-RateLimit-Limit' => $maxAttempts,
            'X-RateLimit-Remaining' => $result['remaining']
        ]);
    }

    protected function resolveRequestSignature($request)
    {
        if ($user = $request->user()) {
            return 'user:' . $user->id;
        }

        return 'ip:' . $request->ip();
    }
}
