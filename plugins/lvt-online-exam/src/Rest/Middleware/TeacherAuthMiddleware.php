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

    public function canManageClasses($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::MANAGE_CLASSES, $request);
    }

    public function canManageStudents($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::MANAGE_STUDENTS, $request);
    }

    public function canManageQuestions($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::MANAGE_QUESTIONS, $request);
    }

    public function canManageExams($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::MANAGE_EXAMS, $request);
    }

    public function canGradeAttempts($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::GRADE_ATTEMPTS, $request);
    }

    public function canViewAnalytics($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::VIEW_ANALYTICS, $request);
    }

    public function canImportExport($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::IMPORT_EXPORT, $request);
    }

    public function canManageTeachers($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::MANAGE_TEACHERS, $request);
    }

    public function canModerateQuestions($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::MODERATE_QUESTIONS, $request);
    }

    public function canViewPublicLibrary($request = null): bool|WP_Error
    {
        return $this->requireCap(\LVT\OnlineExam\Permissions\Capabilities::VIEW_PUBLIC_LIBRARY, $request);
    }

    /**
     * @param WP_REST_Request|null $request
     */
    private function requireCap(string $capability, $request = null): bool|WP_Error
    {
        unset($request);
        $access = $this->canAccess();
        if ($access !== true) {
            return $access;
        }

        if (!$this->policy->requireCapability($capability)) {
            return new WP_Error(
                'loe_forbidden',
                __('Missing required capability.', 'lvt-online-exam'),
                array('status' => 403)
            );
        }

        return true;
    }
}
