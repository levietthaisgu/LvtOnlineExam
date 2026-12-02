<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Questions\QuestionService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class QuestionsController
{
    private QuestionService $questions;

    private TeacherAuthMiddleware $middleware;

    public function __construct(?QuestionService $questions = null, ?TeacherAuthMiddleware $middleware = null)
    {
        $this->questions = $questions ?? new QuestionService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route(
            'loe/v1',
            '/questions',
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
            '/questions/(?P<id>\d+)',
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
            '/questions/(?P<id>\d+)/options',
            array(
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'options'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'addOption'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
            )
        );

        register_rest_route(
            'loe/v1',
            '/questions/(?P<id>\d+)/options/(?P<option_id>\d+)',
            array(
                array(
                    'methods' => 'PATCH',
                    'callback' => array($this, 'updateOption'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
                array(
                    'methods' => 'DELETE',
                    'callback' => array($this, 'deleteOption'),
                    'permission_callback' => array($this->middleware, 'canManageQuestions'),
                ),
            )
        );
    }

    public function index(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $subjectId = $request->get_param('subject_id');
        $topicId = $request->get_param('topic_id');
        $result = $this->questions->list(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20,
            (string) ($request->get_param('search') ?? ''),
            (string) ($request->get_param('type') ?? ''),
            (string) ($request->get_param('status') ?? ''),
            $subjectId !== null && $subjectId !== '' ? (int) $subjectId : null,
            $topicId !== null && $topicId !== '' ? (int) $topicId : null,
            array(
                'visibility' => (string) ($request->get_param('visibility') ?? ''),
                'moderation_status' => (string) ($request->get_param('moderation_status') ?? ''),
                'difficulty' => (string) ($request->get_param('difficulty') ?? ''),
            )
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function store(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->questions->create($request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function show(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->questions->get((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function update(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->questions->update((int) $request['id'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function destroy(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->questions->delete((int) $request['id']);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array('deleted' => true, 'id' => (int) $request['id']), 200);
    }

    public function options(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->questions->listOptions((int) $request['id']);

        return $result instanceof WP_Error
            ? $result
            : new WP_REST_Response(array('items' => $result), 200);
    }

    public function addOption(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->questions->addOption((int) $request['id'], $request->get_json_params() ?: $request->get_params());

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function updateOption(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->questions->updateOption(
            (int) $request['id'],
            (int) $request['option_id'],
            $request->get_json_params() ?: $request->get_params()
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function deleteOption(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->questions->deleteOption((int) $request['id'], (int) $request['option_id']);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(
            array(
                'deleted' => true,
                'question_id' => (int) $request['id'],
                'option_id' => (int) $request['option_id'],
            ),
            200
        );
    }
}
