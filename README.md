# API Rate Limiter

Advanced rate limiting middleware with multiple algorithms and Redis backend.

## Features

- Token bucket algorithm
- Leaky bucket algorithm
- Fixed window counters
- Sliding window log
- Redis-backed storage
- Per-user, per-IP, per-route limits
- Retry-After headers
- Custom rate limit rules

## Usage

```php
// Middleware
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/api/users', 'UserController@index');
});

// Custom limits
RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()->id);
});

// Multiple tiers
RateLimiter::for('premium-api', function (Request $request) {
    return $request->user()->isPremium()
        ? Limit::perMinute(1000)
        : Limit::perMinute(60);
});
```

## Algorithms

- **Token Bucket**: Smooth rate limiting with burst support
- **Leaky Bucket**: Constant output rate
- **Fixed Window**: Simple counter per time window
- **Sliding Window**: More accurate, no boundary issues

## Requirements

- PHP 7.2+
- Laravel 5.8
- Redis
