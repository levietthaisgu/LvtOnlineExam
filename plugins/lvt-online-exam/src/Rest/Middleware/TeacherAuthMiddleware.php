<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Rest\Middleware;

use LVT\OnlineExam\Permissions\Policy;
use WP_Error;
use WP_REST_Request;

/**
 * REST permission helpers for teachers.
 */
final class TeacherAuthMiddleware
{
    private Policy $policy;

    public function __construct(?Policy $policy = null)
    {
        $this->policy = $policy ?? new Policy();
    }

    /**
     * @param WP_REST_Request $request
     */
    public function canAccess($request = null): bool|WP_Error
    {
        unset($request);
        if (!$this->policy->canAccessTeacherRest()) {
            return new WP_Error(
                'loe_forbidden',
                __('Teacher authentication required.', 'lvt-online-exam'),
                array('status' => 401)
            );
        }

        return true;
    }
}
