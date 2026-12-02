<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Attempts\AttemptService;
use LVT\OnlineExam\Rest\Middleware\RateLimiter;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class AttemptsController
{
    private AttemptService $attempts;

    private TeacherAuthMiddleware $middleware;

    private RateLimiter $rateLimiter;

    public function __construct(
        ?AttemptService $attempts = null,
        ?TeacherAuthMiddleware $middleware = null,
        ?RateLimiter $rateLimiter = null
    ) {
        $this->attempts = $attempts ?? new AttemptService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
        $this->rateLimiter = $rateLimiter ?? new RateLimiter();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/public/exams/(?P<slug>[a-z0-9\-]+)/start',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'start'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'loe/v1',
            '/attempts/current',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'current'),
                    'permission_callback' => '__return_true',
                ),
                array(
                    'methods' => 'PATCH',
                    'callback' => array($this, 'saveAnswers'),
                    'permission_callback' => '__return_true',
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/attempts/submit',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'submit'),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/attempts',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'listForExam'),
                'permission_callback' => array($this->middleware, 'canManageExams'),
            )
        );
    }

    public function start(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $limited = $this->rateLimiter->attempt('start:' . (string) $request['slug'], 20, 60);
        if ($limited !== true) {
            return $limited;
        }

        $result = $this->attempts->start((string) $request['slug'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function current(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $token = $request->get_header('X-LOE-Attempt-Token');
        $result = $this->attempts->getForStudent(is_string($token) ? $token : null);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function saveAnswers(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $limited = $this->rateLimiter->attempt('answers', 60, 60);
        if ($limited !== true) {
            return $limited;
        }

        $params = $request->get_json_params() ?: $request->get_params();
        $answers = $params['answers'] ?? array();
        if (!is_array($answers)) {
            return new WP_Error('loe_invalid', __('answers must be an array.', 'lvt-online-exam'), array('status' => 400));
        }

        $token = $request->get_header('X-LOE-Attempt-Token');
        $result = $this->attempts->saveAnswers($answers, is_string($token) ? $token : null);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function submit(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $limited = $this->rateLimiter->attempt('submit', 10, 60);
        if ($limited !== true) {
            return $limited;
        }

        $token = $request->get_header('X-LOE-Attempt-Token');
        $result = $this->attempts->submit(is_string($token) ? $token : null);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function listForExam(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->attempts->listForExam(
            (int) $request['id'],
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }
}
