<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Exams\ExamService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class ExamsController
{
    private ExamService $exams;

    private TeacherAuthMiddleware $middleware;

    public function __construct(?ExamService $exams = null, ?TeacherAuthMiddleware $middleware = null)
    {
        $this->exams = $exams ?? new ExamService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/exams',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'index'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'store'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'show'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
                array(
                    'methods' => 'PATCH',
                    'callback' => array($this, 'update'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
                array(
                    'methods' => 'DELETE',
                    'callback' => array($this, 'destroy'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/publish',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'publish'),
                'permission_callback' => array($this->middleware, 'canManageExams'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/close',
            array(
                'methods' => 'POST',
                'callback' => array($this, 'close'),
                'permission_callback' => array($this->middleware, 'canManageExams'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/questions',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'questions'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'addQuestion'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
                array(
                    'methods' => 'PUT',
                    'callback' => array($this, 'replaceQuestions'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/questions/(?P<question_id>\d+)',
            array(
                'methods' => 'DELETE',
                'callback' => array($this, 'removeQuestion'),
                'permission_callback' => array($this->middleware, 'canManageExams'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/assignments',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'assignments'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'addAssignment'),
                    'permission_callback' => array($this->middleware, 'canManageExams'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/exams/(?P<id>\d+)/assignments/(?P<assignment_id>\d+)',
            array(
                'methods' => 'DELETE',
                'callback' => array($this, 'removeAssignment'),
                'permission_callback' => array($this->middleware, 'canManageExams'),
            )
        );

        register_rest_route(
            'loe/v1',
            '/public/exams/(?P<slug>[a-z0-9\-]+)',
            array(
                'methods' => 'GET',
                'callback' => array($this, 'publicShow'),
                'permission_callback' => '__return_true',
            )
        );
    }

    public function index(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $subjectId = $request->get_param('subject_id');
        $result = $this->exams->list(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20,
            (string) ($request->get_param('search') ?? ''),
            (string) ($request->get_param('status') ?? ''),
            $subjectId !== null && $subjectId !== '' ? (int) $subjectId : null
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function store(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->create($request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function show(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->get((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function update(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->update((int) $request['id'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function destroy(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->delete((int) $request['id']);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array('deleted' => true, 'id' => (int) $request['id']), 200);
    }

    public function publish(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->publish((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function close(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->close((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function questions(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->listQuestions((int) $request['id']);

        return $result instanceof WP_Error
            ? $result
            : new WP_REST_Response(array('items' => $result), 200);
    }

    public function addQuestion(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->addQuestion((int) $request['id'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function replaceQuestions(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        $items = $params['questions'] ?? $params['question_ids'] ?? array();
        if (!is_array($items)) {
            return new WP_Error('loe_invalid', __('questions must be an array.', 'lvt-online-exam'), array('status' => 400));
        }
        $result = $this->exams->setQuestions((int) $request['id'], $items);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function removeQuestion(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->removeQuestion((int) $request['id'], (int) $request['question_id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function assignments(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->listAssignments((int) $request['id']);

        return $result instanceof WP_Error
            ? $result
            : new WP_REST_Response(array('items' => $result), 200);
    }

    public function addAssignment(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->addAssignment((int) $request['id'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function removeAssignment(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->removeAssignment((int) $request['id'], (int) $request['assignment_id']);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(
            array(
                'deleted' => true,
                'exam_id' => (int) $request['id'],
                'assignment_id' => (int) $request['assignment_id'],
            ),
            200
        );
    }

    public function publicShow(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->exams->publicBySlug((string) $request['slug']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }
}
