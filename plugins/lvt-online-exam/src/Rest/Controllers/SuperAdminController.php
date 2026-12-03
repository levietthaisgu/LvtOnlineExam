<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Core\Config;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use LVT\OnlineExam\Modules\Library\PublicLibraryService;
use LVT\OnlineExam\Modules\Questions\QuestionService;
use LVT\OnlineExam\Modules\Accounts\RoleChangeRequestService;
use LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class SuperAdminController
{
    private TeacherAccountService $teachers;

    private QuestionService $questions;

    private PublicLibraryService $library;

    private ActivityLogService $logs;

    private RoleChangeRequestService $roleChanges;

    private TeacherAuthMiddleware $middleware;

    public function __construct(
        ?TeacherAccountService $teachers = null,
        ?QuestionService $questions = null,
        ?PublicLibraryService $library = null,
        ?ActivityLogService $logs = null,
        ?RoleChangeRequestService $roleChanges = null,
        ?TeacherAuthMiddleware $middleware = null
    ) {
        $this->teachers = $teachers ?? new TeacherAccountService();
        $this->questions = $questions ?? new QuestionService();
        $this->library = $library ?? new PublicLibraryService();
        $this->logs = $logs ?? new ActivityLogService();
        $this->roleChanges = $roleChanges ?? new RoleChangeRequestService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route('loe/v1', '/sa/stats', array(
            'methods' => 'GET',
            'callback' => array($this, 'stats'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/teachers', array(
            'methods' => 'GET',
            'callback' => array($this, 'listTeachers'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/teachers/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'getTeacher'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/teachers/(?P<id>\d+)/status', array(
            'methods' => 'POST',
            'callback' => array($this, 'setStatus'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/teachers/(?P<id>\d+)/password-reset', array(
            'methods' => 'POST',
            'callback' => array($this, 'passwordReset'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/questions', array(
            'methods' => 'GET',
            'callback' => array($this, 'listQuestions'),
            'permission_callback' => array($this->middleware, 'canModerateQuestions'),
        ));

        register_rest_route('loe/v1', '/sa/questions/(?P<id>\d+)/moderate', array(
            'methods' => 'POST',
            'callback' => array($this, 'moderate'),
            'permission_callback' => array($this->middleware, 'canModerateQuestions'),
        ));

        register_rest_route('loe/v1', '/sa/activity', array(
            'methods' => 'GET',
            'callback' => array($this, 'activity'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/settings', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'getSettings'),
                'permission_callback' => array($this->middleware, 'canManageTeachers'),
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'saveSettings'),
                'permission_callback' => array($this->middleware, 'canManageTeachers'),
            ),
        ));

        register_rest_route('loe/v1', '/sa/role-change-requests', array(
            'methods' => 'GET',
            'callback' => array($this, 'listRoleChanges'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/role-change-requests/(?P<id>\d+)/decide', array(
            'methods' => 'POST',
            'callback' => array($this, 'decideRoleChange'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));
    }

    public function listRoleChanges(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->roleChanges->listForAdmin(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20,
            (string) ($request->get_param('status') ?? 'pending')
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function decideRoleChange(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        $result = $this->roleChanges->decide(
            (int) $request['id'],
            (string) ($params['decision'] ?? ''),
            (string) ($params['note'] ?? '')
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function stats(): WP_REST_Response|WP_Error
    {
        return new WP_REST_Response($this->teachers->systemStats(), 200);
    }

    public function listTeachers(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->teachers->list(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 20,
            (string) ($request->get_param('search') ?? ''),
            (string) ($request->get_param('status') ?? ''),
            (string) ($request->get_param('order_by') ?? 'registered'),
            (string) ($request->get_param('order') ?? 'DESC'),
            (string) ($request->get_param('role') ?? '')
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function getTeacher(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->teachers->get((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function setStatus(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        $result = $this->teachers->setStatus((int) $request['id'], (string) ($params['status'] ?? ''));

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function passwordReset(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->teachers->sendPasswordReset((int) $request['id']);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function listQuestions(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $owner = $request->get_param('teacher_id');
        $repo = new \LVT\OnlineExam\Database\Repositories\QuestionRepository();
        $page = max(1, (int) $request->get_param('page') ?: 1);
        $perPage = min(100, max(1, (int) $request->get_param('per_page') ?: 20));
        $result = $repo->listForTeacher(
            0,
            true,
            $page,
            $perPage,
            (string) ($request->get_param('search') ?? ''),
            (string) ($request->get_param('type') ?? ''),
            (string) ($request->get_param('status') ?? ''),
            $request->get_param('subject_id') !== null && $request->get_param('subject_id') !== ''
                ? (int) $request->get_param('subject_id') : null,
            $request->get_param('topic_id') !== null && $request->get_param('topic_id') !== ''
                ? (int) $request->get_param('topic_id') : null,
            array(
                'visibility' => (string) ($request->get_param('visibility') ?? ''),
                'moderation_status' => (string) ($request->get_param('moderation_status') ?? ''),
                'difficulty' => (string) ($request->get_param('difficulty') ?? ''),
                'owner_teacher_id' => $owner !== null && $owner !== '' ? (int) $owner : null,
            )
        );

        $items = array();
        foreach ($result['items'] as $row) {
            $got = $this->questions->get((int) $row->id);
            if ($got instanceof WP_Error) {
                continue;
            }
            $ownerUser = get_user_by('id', (int) $row->teacher_id);
            $got['teacher_name'] = $ownerUser ? $ownerUser->display_name : null;
            $items[] = $got;
        }

        return new WP_REST_Response(array(
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        ), 200);
    }

    public function moderate(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        $result = $this->library->moderate(
            (int) $request['id'],
            (string) ($params['decision'] ?? ''),
            (string) ($params['note'] ?? '')
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function activity(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        return new WP_REST_Response(
            $this->logs->list(
                (int) $request->get_param('page') ?: 1,
                (int) $request->get_param('per_page') ?: 20,
                (string) ($request->get_param('action') ?? '')
            ),
            200
        );
    }

    public function getSettings(): WP_REST_Response
    {
        return new WP_REST_Response(Config::settings(), 200);
    }

    public function saveSettings(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        $current = Config::settings();
        if (array_key_exists('public_library_manual_moderation', $params)) {
            $current['public_library_manual_moderation'] = !empty($params['public_library_manual_moderation']);
        }
        if (array_key_exists('keep_data_on_uninstall', $params)) {
            $current['keep_data_on_uninstall'] = !empty($params['keep_data_on_uninstall']);
        }
        update_option('loe_settings', $current, false);
        $this->logs->record('sa.settings', null, array('result' => 'ok', 'settings' => $current));

        return new WP_REST_Response($current, 200);
    }
}
