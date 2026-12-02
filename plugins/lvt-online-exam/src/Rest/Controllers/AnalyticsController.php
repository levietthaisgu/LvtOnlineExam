<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Analytics\AnalyticsService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class AnalyticsController
{
    private AnalyticsService $analytics;

    private TeacherAuthMiddleware $middleware;

    public function __construct(
        ?AnalyticsService $analytics = null,
        ?TeacherAuthMiddleware $middleware = null
    ) {
        $this->analytics = $analytics ?? new AnalyticsService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/analytics',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'forExam'),
                'permission_callback' => array($this->middleware, 'canViewAnalytics'),
            )
        );
    }

    public function forExam(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->analytics->forExam((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }
}
