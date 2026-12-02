<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Classes\ClassService;
use LVT\OnlineExam\Modules\Students\StudentService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class ClassesController
{
    private ClassService $classes;

    private StudentService $students;

    private TeacherAuthMiddleware $middleware;

    public function __construct(
        ?ClassService $classes = null,
        ?StudentService $students = null,
        ?TeacherAuthMiddleware $middleware = null
    ) {
        $this->classes = $classes ?? new ClassService();
        $this->students = $students ?? new StudentService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/classes',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'index'),
                    'permission_callback' => array($this->middleware, 'canManageClasses'),
                ),
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'store'),
                    'permission_callback' => array($this->middleware, 'canManageClasses'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/classes/(?P<id>\d+)',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'show'),
                    'permission_callback' => array($this->middleware, 'canManageClasses'),
                ),
                array(
                    'methods' => 'PATCH',
                    'callback' => array($this, 'update'),
                    'permission_callback' => array($this->middleware, 'canManageClasses'),
                ),
                array(
                    'methods' => 'DELETE',
                    'callback' => array($this, 'destroy'),
                    'permission_callback' => array($this->middleware, 'canManageClasses'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/classes/(?P<id>\d+)/students',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'students'),
                    'permission_callback' => array($this->middleware, 'canManageClasses'),
                ),
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'enroll'),
                    'permission_callback' => array($this->middleware, 'canManageClasses'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/classes/(?P<id>\d+)/students/(?P<student_id>\d+)',
            array(
                'methods' => 'DELETE',
                'callback' => array($this, 'unenroll'),
                'permission_callback' => array($this->middleware, 'canManageClasses'),
            )
        );
    }

    public function index(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->classes->list(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20,
            (string) ($request->get_param('search') ?? ''),
            (string) ($request->get_param('status') ?? '')
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function store(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->classes->create($request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function show(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->classes->get((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function update(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->classes->update((int) $request['id'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function destroy(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->classes->delete((int) $request['id']);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array('deleted' => true, 'id' => (int) $request['id']), 200);
    }

    public function students(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->students->listForClass((int) $request['id']);

        return $result instanceof WP_Error
            ? $result
            : new WP_REST_Response(array('items' => $result), 200);
    }

    public function enroll(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        $classId = (int) $request['id'];
        $ids = array();
        if (isset($params['student_ids']) && is_array($params['student_ids'])) {
            $ids = array_map('intval', $params['student_ids']);
        } elseif (isset($params['student_id'])) {
            $ids = array((int) $params['student_id']);
        }

        if ($ids === array()) {
            return new WP_Error('loe_invalid', __('student_id or student_ids is required.', 'lvt-online-exam'), array('status' => 400));
        }

        foreach ($ids as $studentId) {
            $result = $this->students->enroll($classId, $studentId);
            if ($result instanceof WP_Error) {
                return $result;
            }
        }

        $list = $this->students->listForClass($classId);

        return $list instanceof WP_Error
            ? $list
            : new WP_REST_Response(array('items' => $list), 200);
    }

    public function unenroll(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->students->unenroll((int) $request['id'], (int) $request['student_id']);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(
            array(
                'deleted' => true,
                'class_id' => (int) $request['id'],
                'student_id' => (int) $request['student_id'],
            ),
            200
        );
    }
}
