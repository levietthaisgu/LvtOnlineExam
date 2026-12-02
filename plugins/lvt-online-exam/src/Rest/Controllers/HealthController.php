<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Database\Migrator;
use LVT\OnlineExam\Rest\Middleware\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

final class HealthController
{
    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/health',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'handle'),
                'permission_callback' => '__return_true',
            )
        );
    }

    public function handle(WP_REST_Request $request): WP_REST_Response
    {
        unset($request);
        $limit = (new RateLimiter())->attempt('health', 120, 60);
        if (is_wp_error($limit)) {
            return new WP_REST_Response($limit->get_error_data() + array('code' => $limit->get_error_code(), 'message' => $limit->get_error_message()), 429);
        }

        $migrator = new Migrator();
        $tables = $migrator->status();
        $missing = array_keys(array_filter($tables, static fn(bool $ok): bool => !$ok));

        return new WP_REST_Response(
            array(
                'ok' => $missing === array(),
                'plugin' => 'lvt-online-exam',
                'version' => LOE_VERSION,
                'db_version' => (int) get_option('loe_db_version', 0),
                'expected_db_version' => (int) LOE_DB_VERSION,
                'tables_ok' => count($tables) - count($missing),
                'tables_total' => count($tables),
                'missing_tables' => $missing,
            ),
            200
        );
    }
}
