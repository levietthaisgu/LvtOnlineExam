<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Modules\Accounts\RoleChangeRequestService;
use LVT\OnlineExam\Modules\Accounts\UserProfileService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class MeController
{
    private TeacherAuth $auth;

    private TeacherAuthMiddleware $middleware;

    private RoleChangeRequestService $roleChanges;

    private UserProfileService $profiles;

    public function __construct(
        ?TeacherAuth $auth = null,
        ?TeacherAuthMiddleware $middleware = null,
        ?RoleChangeRequestService $roleChanges = null,
        ?UserProfileService $profiles = null
    ) {
        $this->auth = $auth ?? new TeacherAuth();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
        $this->roleChanges = $roleChanges ?? new RoleChangeRequestService();
        $this->profiles = $profiles ?? new UserProfileService();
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

        register_rest_route('loe/v1', '/account/role-change-requests', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'listMyRoleChanges'),
                'permission_callback' => array($this->middleware, 'canAccess'),
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'submitRoleChange'),
                'permission_callback' => array($this->middleware, 'canAccess'),
            ),
        ));

        register_rest_route('loe/v1', '/account/profile', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'getProfile'),
                'permission_callback' => array($this->middleware, 'canAccess'),
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'saveProfile'),
                'permission_callback' => array($this->middleware, 'canAccess'),
            ),
        ));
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
            if (is_string($nonce) && $nonce !== '') {
                return new WP_Error('loe_bad_nonce', __('Invalid REST nonce.', 'lvt-online-exam'), array('status' => 403));
            }
        }

        return new WP_REST_Response(
            array(
                'pong' => true,
                'teacher_id' => $this->auth->currentTeacherId(),
                'account_id' => $this->auth->currentAccountId(),
                'account_role' => $this->auth->currentAccountRole(),
                'server_time' => gmdate('c'),
            ),
            200
        );
    }

    public function listMyRoleChanges(): WP_REST_Response|WP_Error
    {
        $result = $this->roleChanges->listMine();

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function submitRoleChange(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        // Never accept a client-asserted current role — backend derives from WP user.
        $result = $this->roleChanges->submit(
            (string) ($params['to_role'] ?? ''),
            (string) ($params['reason'] ?? '')
        );

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 201);
    }

    public function getProfile(): WP_REST_Response|WP_Error
    {
        $result = $this->profiles->getMine();

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }

    public function saveProfile(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params() ?: $request->get_params();
        if (!is_array($params)) {
            $params = array();
        }
        $result = $this->profiles->updateMine($params);

        return $result instanceof WP_Error ? $result : new WP_REST_Response($result, 200);
    }
}
