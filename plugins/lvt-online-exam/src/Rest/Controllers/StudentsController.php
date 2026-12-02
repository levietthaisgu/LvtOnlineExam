<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Students\StudentService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class StudentsController
{
    private StudentService $students;

    private TeacherAuthMiddleware $middleware;

    public function __construct(?StudentService $students = null, ?TeacherAuthMiddleware $middleware = null)
    {
        $this->students = $students ?? new StudentService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/students',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'index'),
                    'permission_callback' => array($this->middleware, 'canManageStudents'),
                ),
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'store'),
                    'permission_callback' => array($this->middleware, 'canManageStudents'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/students/(?P<id>\d+)',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'show'),
                    'permission_callback' => array($this->middleware, 'canManageStudents'),
                ),
                array(
                    'methods' => 'PATCH',
                    'callback' => array($this, 'update'),
                    'permission_callback' => array($this->middleware, 'canManageStudents'),
                ),
                array(
                    'methods' => 'DELETE',
                    'callback' => array($this, 'destroy'),
                    'permission_callback' => array($this->middleware, 'canManageStudents'),
                ),
            )
        );
    }

    public function index(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $classId = $request->get_param('class_id');
        $result = $this->students->list(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20,
            (string) ($request->get_param('search') ?? ''),
            $classId !== null && $classId !== '' ? (int) $classId : null
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function store(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->students->create($request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function show(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->students->get((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function update(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->students->update((int) $request['id'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function destroy(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->students->delete((int) $request['id']);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array('deleted' => true, 'id' => (int) $request['id']), 200);
    }
}
