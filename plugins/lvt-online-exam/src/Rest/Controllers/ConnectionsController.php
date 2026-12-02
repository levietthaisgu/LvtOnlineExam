<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Connections\ConnectionService;
use LVT\OnlineExam\Modules\Connections\NotificationService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class ConnectionsController
{
    private ConnectionService $connections;

    private NotificationService $notifications;

    private TeacherAuthMiddleware $middleware;

    public function __construct(
        ?ConnectionService $connections = null,
        ?NotificationService $notifications = null,
        ?TeacherAuthMiddleware $middleware = null
    ) {
        $this->connections = $connections ?? new ConnectionService();
        $this->notifications = $notifications ?? new NotificationService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        $auth = array($this->middleware, 'canAccess');

        register_rest_route('loe/v1', '/teacher/connections/discover', array(
            'methods' => 'GET',
            'callback' => array($this, 'discover'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/connections', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'listConnections'),
                'permission_callback' => $auth,
            ),
        ));

        register_rest_route('loe/v1', '/teacher/connections/badge', array(
            'methods' => 'GET',
            'callback' => array($this, 'badge'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/connections/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'disconnect'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/connection-requests', array(
            'methods' => 'POST',
            'callback' => array($this, 'send'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/connection-requests/sent', array(
            'methods' => 'GET',
            'callback' => array($this, 'sent'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/connection-requests/received', array(
            'methods' => 'GET',
            'callback' => array($this, 'received'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/connection-requests/(?P<id>\d+)', array(
            'methods' => 'DELETE',
            'callback' => array($this, 'cancel'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/connection-requests/(?P<id>\d+)/accept', array(
            'methods' => 'POST',
            'callback' => array($this, 'accept'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/connection-requests/(?P<id>\d+)/reject', array(
            'methods' => 'POST',
            'callback' => array($this, 'reject'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/notifications', array(
            'methods' => 'GET',
            'callback' => array($this, 'notifications'),
            'permission_callback' => $auth,
        ));

        register_rest_route('loe/v1', '/teacher/notifications/(?P<id>\d+)/read', array(
            'methods' => 'POST',
            'callback' => array($this, 'readNotification'),
            'permission_callback' => $auth,
        ));
    }

    public function discover(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->connections->discover(
            (string) ($request->get_param('search') ?? ''),
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 12
        );

        return $this->respond($result);
    }

    public function listConnections(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->connections->listConnections(
            (string) ($request->get_param('search') ?? ''),
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 12
        );

        return $this->respond($result);
    }

    public function badge(): WP_REST_Response|WP_Error
    {
        return $this->respond($this->connections->badge());
    }

    public function disconnect(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        return $this->respond($this->connections->disconnect((int) $request->get_param('id')));
    }

    public function send(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = array();
        }
        $receiver = (int) ($params['receiver_teacher_id'] ?? $request->get_param('receiver_teacher_id') ?? 0);

        return $this->respond($this->connections->sendRequest($receiver), 201);
    }

    public function sent(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        return $this->respond($this->connections->listSent(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 12
        ));
    }

    public function received(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        return $this->respond($this->connections->listReceived(
            (int) $request->get_param('page') ?: 1,
            (int) $request->get_param('per_page') ?: 12
        ));
    }

    public function cancel(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        return $this->respond($this->connections->cancelRequest((int) $request->get_param('id')));
    }

    public function accept(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        return $this->respond($this->connections->acceptRequest((int) $request->get_param('id')));
    }

    public function reject(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        return $this->respond($this->connections->rejectRequest((int) $request->get_param('id')));
    }

    public function notifications(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        return $this->respond($this->notifications->listMine((int) $request->get_param('limit') ?: 20));
    }

    public function readNotification(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $result = $this->notifications->markRead((int) $request->get_param('id'));
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array('ok' => true), 200);
    }

    /**
     * @param array<string, mixed>|WP_Error $result
     */
    private function respond(array|WP_Error $result, int $success = 200): WP_REST_Response|WP_Error
    {
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response($result, $success);
    }
}
