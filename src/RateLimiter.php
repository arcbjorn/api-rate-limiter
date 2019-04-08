<?php

namespace Arcbjorn\RateLimiter;

use Illuminate\Support\Facades\Redis;

class RateLimiter
{
    protected $redis;

    public function __construct()
    {
        $this->redis = Redis::connection();
    }

    public function attempt($key, $maxAttempts, $decayMinutes)
    {
        $attempts = $this->redis->get($key) ?: 0;

        if ($attempts >= $maxAttempts) {
            $ttl = $this->redis->ttl($key);
            return [
                'allowed' => false,
                'retryAfter' => $ttl > 0 ? $ttl : $decayMinutes * 60
            ];
        }

        $this->hit($key, $decayMinutes);

        return [
            'allowed' => true,
            'remaining' => $maxAttempts - ($attempts + 1)
        ];
    }

    protected function hit($key, $decayMinutes)
    {
        $this->redis->incr($key);
        $this->redis->expire($key, $decayMinutes * 60);
    }

    public function tokenBucket($key, $capacity, $refillRate, $tokens = 1)
    {
        $now = microtime(true);
        $bucketKey = "token_bucket:{$key}";

        $bucket = $this->redis->get($bucketKey);
        $bucket = $bucket ? json_decode($bucket, true) : [
            'tokens' => $capacity,
            'last_refill' => $now
        ];

        $elapsed = $now - $bucket['last_refill'];
        $refill = floor($elapsed * $refillRate);

        $bucket['tokens'] = min($capacity, $bucket['tokens'] + $refill);
        $bucket['last_refill'] = $now;

        if ($bucket['tokens'] >= $tokens) {
            $bucket['tokens'] -= $tokens;
            $this->redis->setex($bucketKey, 3600, json_encode($bucket));

            return ['allowed' => true, 'tokens' => $bucket['tokens']];
        }

        $this->redis->setex($bucketKey, 3600, json_encode($bucket));
        return ['allowed' => false, 'tokens' => $bucket['tokens']];
    }

    public function slidingWindow($key, $maxAttempts, $windowSeconds)
    {
        $now = time();
        $windowKey = "sliding:{$key}";

        $this->redis->zremrangebyscore($windowKey, 0, $now - $windowSeconds);

        $count = $this->redis->zcard($windowKey);

        if ($count >= $maxAttempts) {
            return [
                'allowed' => false,
                'retryAfter' => $windowSeconds
            ];
        }

        $this->redis->zadd($windowKey, $now, uniqid('', true));
        $this->redis->expire($windowKey, $windowSeconds);

        return [
            'allowed' => true,
            'remaining' => $maxAttempts - ($count + 1)
        ];
    }

    public function clear($key)
    {
        $this->redis->del($key);
    }
}
