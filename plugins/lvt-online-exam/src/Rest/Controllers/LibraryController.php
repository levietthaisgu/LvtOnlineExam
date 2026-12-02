<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Library\PublicLibraryService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class LibraryController
{
    private PublicLibraryService $library;

    private TeacherAuthMiddleware $middleware;

    public function __construct(
        ?PublicLibraryService $library = null,
        ?TeacherAuthMiddleware $middleware = null
    ) {
        $this->library = $library ?? new PublicLibraryService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route('loe/v1', '/library/questions', array(
            'methods' => 'GET',
            'callback' => array($this, 'browse'),
            'permission_callback' => array($this->middleware, 'canViewPublicLibrary'),
        ));

        register_rest_route('loe/v1', '/library/questions/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'preview'),
            'permission_callback' => array($this->middleware, 'canViewPublicLibrary'),
        ));

        register_rest_route('loe/v1', '/library/questions/(?P<id>\d+)/copy', array(
            'methods' => 'POST',
            'callback' => array($this, 'copy'),
            'permission_callback' => array($this->middleware, 'canViewPublicLibrary'),
        ));

        register_rest_route('loe/v1', '/questions/(?P<id>\d+)/visibility', array(
            'methods' => 'POST',
            'callback' => array($this, 'setVisibility'),
            'permission_callback' => array($this->middleware, 'canManageQuestions'),
        ));
    }

    public function browse(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $subject = $request->get_param('subject_id');
        $topic = $request->get_param('topic_id');
        $result = $this->library->browse(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20,
            (string) ($request->get_param('search') ?? ''),
            (string) ($request->get_param('type') ?? ''),
            $subject !== null && $subject !== '' ? (int) $subject : null,
            $topic !== null && $topic !== '' ? (int) $topic : null,
            (string) ($request->get_param('difficulty') ?? ''),
            (string) ($request->get_param('order_by') ?? 'newest')
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function preview(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->library->preview((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function copy(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->library->copyToBank((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function setVisibility(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        $result = $this->library->setVisibility((int) $request['id'], (string) ($params['visibility'] ?? ''));

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }
}
