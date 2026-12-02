<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class MeController
{
    private TeacherAuth $auth;

    private TeacherAuthMiddleware $middleware;

    public function __construct(?TeacherAuth $auth = null, ?TeacherAuthMiddleware $middleware = null)
    {
        $this->auth = $auth ?? new TeacherAuth();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/me',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'me'),
                'permission_callback' => array($this->middleware, 'canAccess'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/auth/teacher/ping',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'ping'),
                'permission_callback' => array($this->middleware, 'canAccess'),
            )
        );
    }

    public function me(WP_REST_Request $request): WP_REST_Response
    {
        unset($request);

        return new WP_REST_Response($this->auth->mePayload(), 200);
    }

    public function ping(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $nonce = $request->get_header('X-WP-Nonce');
        if (!is_string($nonce) || !wp_verify_nonce($nonce, 'wp_rest')) {
            // Cookie auth still works for same-origin; soft-check only when header present.
            if (is_string($nonce) && $nonce !== '') {
                return new WP_Error('loe_bad_nonce', __('Invalid REST nonce.', 'lvt-online-exam'), array('status' => 403));
            }
        }

        return new WP_REST_Response(
            array(
                'pong' => true,
                'teacher_id' => $this->auth->currentTeacherId(),
                'server_time' => gmdate('c'),
            ),
            200
        );
    }
}
