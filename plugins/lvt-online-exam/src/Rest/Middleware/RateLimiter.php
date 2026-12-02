<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Middleware;

use WP_Error;

/**
 * Simple transient-based rate limiter for public endpoints.
 */
final class RateLimiter
{
    public function attempt(string $bucket, int $max, int $windowSeconds): true|WP_Error
    {
        $ip = $this->clientIp();
        $key = 'loe_rl_' . md5($bucket . '|' . $ip);
        $count = (int) get_transient($key);
        if ($count >= $max) {
            return new WP_Error(
                'loe_rate_limited',
                __('Too many requests. Please try again later.', 'lvt-online-exam'),
                array('status' => 429)
            );
        }

        set_transient($key, $count + 1, $windowSeconds);

        return true;
    }

    private function clientIp(): string
    {
        if (!empty($_SERVER['REMOTE_ADDR'])) {
            return sanitize_text_field(wp_unslash((string) $_SERVER['REMOTE_ADDR']));
        }

        return 'unknown';
    }
}
