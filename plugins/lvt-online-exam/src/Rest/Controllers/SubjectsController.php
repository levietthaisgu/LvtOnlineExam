<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Subjects\SubjectService;
use LVT\OnlineExam\Modules\Subjects\TopicService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class SubjectsController
{
    private SubjectService $subjects;

    private TopicService $topics;

    private TeacherAuthMiddleware $middleware;

    public function __construct(
        ?SubjectService $subjects = null,
        ?TopicService $topics = null,
        ?TeacherAuthMiddleware $middleware = null
    ) {
        $this->subjects = $subjects ?? new SubjectService();
        $this->topics = $topics ?? new TopicService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/subjects',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'index'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'store'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/subjects/(?P<id>\d+)',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'show'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
                array(
                    'methods' => 'PATCH',
                    'callback' => array($this, 'update'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
                array(
                    'methods' => 'DELETE',
                    'callback' => array($this, 'destroy'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/subjects/(?P<id>\d+)/topics',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'topics'),
                'permission_callback' => array($this->middleware, 'canManageQuestions'),
            )
        );
    }

    public function index(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->subjects->list(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20,
            (string) ($request->get_param('search') ?? ''),
            (string) ($request->get_param('status') ?? '')
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function store(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->subjects->create($request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function show(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->subjects->get((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function update(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->subjects->update((int) $request['id'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function destroy(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->subjects->delete((int) $request['id']);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array('deleted' => true, 'id' => (int) $request['id']), 200);
    }

    public function topics(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->topics->listForSubject((int) $request['id']);

        return $result instanceof WP_Error
            ? $result
            : new WP_REST_Response(array('items' => $result), 200);
    }
}
