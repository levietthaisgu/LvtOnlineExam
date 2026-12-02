<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Controllers;

use LVT\OnlineExam\Modules\Landing\LandingService;
use LVT\OnlineExam\Rest\Middleware\TeacherAuthMiddleware;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class LandingController
{
    private LandingService $landing;

    private TeacherAuthMiddleware $middleware;

    public function __construct(?LandingService $landing = null, ?TeacherAuthMiddleware $middleware = null)
    {
        $this->landing = $landing ?? new LandingService();
        $this->middleware = $middleware ?? new TeacherAuthMiddleware();
    }

    public function register(): void
    {
        register_rest_route('loe/v1', '/landing', array(
            'methods' => 'GET',
            'callback' => array($this, 'published'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route('loe/v1', '/sa/landing', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'getDraft'),
                'permission_callback' => array($this->middleware, 'canManageTeachers'),
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'saveDraft'),
                'permission_callback' => array($this->middleware, 'canManageTeachers'),
            ),
        ));

        register_rest_route('loe/v1', '/sa/landing/publish', array(
            'methods' => 'POST',
            'callback' => array($this, 'publish'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/landing/reset', array(
            'methods' => 'POST',
            'callback' => array($this, 'reset'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/landing/reorder', array(
            'methods' => 'POST',
            'callback' => array($this, 'reorder'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));

        register_rest_route('loe/v1', '/sa/landing/sections/(?P<key>[a-z0-9_-]+)', array(
            'methods' => 'POST',
            'callback' => array($this, 'patchSection'),
            'permission_callback' => array($this->middleware, 'canManageTeachers'),
        ));
    }

    public function published(): WP_REST_Response
    {
        return new WP_REST_Response(array(
            'payload' => $this->landing->getPublished(),
            'meta' => $this->landing->getMeta(),
            'public_url' => $this->landing->publicUrl(),
        ), 200);
    }

    public function getDraft(): WP_REST_Response|WP_Error
    {
        $draft = $this->landing->getDraft();
        if ($draft instanceof WP_Error) {
            return $draft;
        }

        return new WP_REST_Response(array(
            'payload' => $draft,
            'meta' => $this->landing->getMeta(),
            'preview_url' => $this->landing->previewUrl(),
            'public_url' => $this->landing->publicUrl(),
        ), 200);
    }

    public function saveDraft(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = array();
        }
        $payload = isset($params['payload']) && is_array($params['payload']) ? $params['payload'] : $params;
        $result = $this->landing->saveDraft($payload);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array(
            'payload' => $result,
            'meta' => $this->landing->getMeta(),
            'preview_url' => $this->landing->previewUrl(),
        ), 200);
    }

    public function publish(): WP_REST_Response|WP_Error
    {
        $result = $this->landing->publish();
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response($result + array(
            'public_url' => $this->landing->publicUrl(),
            'preview_url' => $this->landing->previewUrl(),
        ), 200);
    }

    public function reset(): WP_REST_Response|WP_Error
    {
        $result = $this->landing->resetToDefaults();
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array(
            'payload' => $result,
            'meta' => $this->landing->getMeta(),
        ), 200);
    }

    public function reorder(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $params = $request->get_json_params();
        $keys = is_array($params) && isset($params['order']) && is_array($params['order'])
            ? $params['order'] : array();
        $result = $this->landing->reorderSections($keys);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array('payload' => $result), 200);
    }

    public function patchSection(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $key = (string) $request->get_param('key');
        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = array();
        }
        $result = $this->landing->patchSection($key, $params);
        if ($result instanceof WP_Error) {
            return $result;
        }

        return new WP_REST_Response(array('payload' => $result), 200);
    }
}
