<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Grading\GradingService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class GradingController
{
    private GradingService $grading;

    private TeacherAuthMiddleware $middleware;

    public function __construct(
        ?GradingService $grading = null,
        ?TeacherAuthMiddleware $middleware = null
    ) {
        $this->grading = $grading ?? new GradingService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/attempts/(?P<id>\d+)',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'getAttempt'),
                'permission_callback' => array($this->middleware, 'canGradeAttempts'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/attempts/(?P<id>\d+)/grade-essay',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'gradeEssay'),
                'permission_callback' => array($this->middleware, 'canGradeAttempts'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/results',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'listResults'),
                'permission_callback' => array($this->middleware, 'canGradeAttempts'),
            )
        );
    }

    public function getAttempt(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->grading->getAttempt((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function gradeEssay(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        $result = $this->grading->gradeEssay((int) $request['id'], is_array($params) ? $params : array());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function listResults(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->grading->listAttempts(
            (int) $request['id'],
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }
}
