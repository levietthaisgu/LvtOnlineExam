<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin;

use LVT\OnlineExam\Admin\Controllers\ClassesPageController;
use LVT\OnlineExam\Admin\Controllers\ConnectionsPageController;
use LVT\OnlineExam\Admin\Controllers\DashboardPlaceholderController;
use LVT\OnlineExam\Admin\Controllers\StudentsPageController;
use LVT\OnlineExam\Admin\Controllers\ExamsPageController;
use LVT\OnlineExam\Admin\Controllers\AnalyticsPageController;
use LVT\OnlineExam\Admin\Controllers\GradingPageController;
use LVT\OnlineExam\Admin\Controllers\ImportExportPageController;
use LVT\OnlineExam\Admin\Controllers\LibraryPageController;
use LVT\OnlineExam\Admin\Controllers\ProfilePageController;
use LVT\OnlineExam\Admin\Controllers\QuestionsPageController;
use LVT\OnlineExam\Admin\Controllers\SubjectsPageController;
use LVT\OnlineExam\Admin\Controllers\SuperAdminPageController;
use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Core\Registerable;
use LVT\OnlineExam\Permissions\Capabilities;

/**
 * Separate WP admin menus for Super Admin vs account roles (teacher/tutor/parent).
 * SA never sees operational menus. Account menus share design; labels vary by role.
 */
final class Menu implements Registerable
{
    private TeacherAuth $auth;

    public function __construct(?TeacherAuth $auth = null)
    {
        $this->auth = $auth ?? new TeacherAuth();
    }

    public function register(): void
    {
        add_action('admin_menu', array($this, 'addMenu'));
    }

    public function addMenu(): void
    {
        if ($this->auth->isSuperAdmin()) {
            $this->addSuperAdminMenu();
            return;
        }

        $this->addAccountMenu();
    }

    private function addSuperAdminMenu(): void
    {
        $sa = new SuperAdminPageController();

        add_menu_page(
            __('LVT Super Admin', 'lvt-online-exam'),
            __('LVT Super Admin', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa',
            array($sa, 'renderDashboard'),
            'dashicons-shield',
            57
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Tổng quan', 'lvt-online-exam'),
            __('Tổng quan', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa'
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Tài khoản', 'lvt-online-exam'),
            __('Tài khoản', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa-teachers',
            array($sa, 'renderTeachers')
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Đổi vai trò', 'lvt-online-exam'),
            __('Đổi vai trò', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa-role-changes',
            array($sa, 'renderRoleChanges')
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Câu hỏi hệ thống', 'lvt-online-exam'),
            __('Câu hỏi hệ thống', 'lvt-online-exam'),
            Capabilities::MODERATE_QUESTIONS,
            'lvt-online-exam-sa-questions',
            array($sa, 'renderQuestions')
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Nhật ký', 'lvt-online-exam'),
            __('Nhật ký', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa-activity',
            array($sa, 'renderActivity')
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Giao diện website', 'lvt-online-exam'),
            __('Giao diện website', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa-landing',
            array($sa, 'renderLanding')
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Đăng ký tài khoản', 'lvt-online-exam'),
            __('Đăng ký tài khoản', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa-registrations',
            array($sa, 'renderRegistrations')
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Cài đặt', 'lvt-online-exam'),
            __('Cài đặt', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa-settings',
            array($sa, 'renderSettings')
        );
    }

    private function addAccountMenu(): void
    {
        $role = $this->auth->currentAccountRole();
        $studentsLabel = $role === Roles::ACCOUNT_PARENT
            ? __('Hồ sơ con', 'lvt-online-exam')
            : __('Học sinh', 'lvt-online-exam');
        $classesLabel = $role === Roles::ACCOUNT_PARENT
            ? __('Nhóm học', 'lvt-online-exam')
            : ($role === Roles::ACCOUNT_TUTOR ? __('Nhóm / Lớp', 'lvt-online-exam') : __('Lớp học', 'lvt-online-exam'));
        $connectionsLabel = __('Kết nối', 'lvt-online-exam');

        add_menu_page(
            __('LVT Online Exam', 'lvt-online-exam'),
            __('LVT Online Exam', 'lvt-online-exam'),
            Capabilities::ACCESS_DASHBOARD,
            'lvt-online-exam',
            array(new DashboardPlaceholderController(), 'render'),
            'dashicons-welcome-learn-more',
            58
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Tổng quan', 'lvt-online-exam'),
            __('Tổng quan', 'lvt-online-exam'),
            Capabilities::ACCESS_DASHBOARD,
            'lvt-online-exam'
        );

        add_submenu_page(
            'lvt-online-exam',
            $classesLabel,
            $classesLabel,
            Capabilities::MANAGE_CLASSES,
            'lvt-online-exam-classes',
            array(new ClassesPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            $studentsLabel,
            $studentsLabel,
            Capabilities::MANAGE_STUDENTS,
            'lvt-online-exam-students',
            array(new StudentsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Môn học', 'lvt-online-exam'),
            __('Môn học', 'lvt-online-exam'),
            Capabilities::MANAGE_QUESTIONS,
            'lvt-online-exam-subjects',
            array(new SubjectsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Câu hỏi', 'lvt-online-exam'),
            __('Câu hỏi', 'lvt-online-exam'),
            Capabilities::MANAGE_QUESTIONS,
            'lvt-online-exam-questions',
            array(new QuestionsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Đề thi', 'lvt-online-exam'),
            __('Đề thi', 'lvt-online-exam'),
            Capabilities::MANAGE_EXAMS,
            'lvt-online-exam-exams',
            array(new ExamsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Chấm bài', 'lvt-online-exam'),
            __('Chấm bài', 'lvt-online-exam'),
            Capabilities::GRADE_ATTEMPTS,
            'lvt-online-exam-grading',
            array(new GradingPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Thống kê', 'lvt-online-exam'),
            __('Thống kê', 'lvt-online-exam'),
            Capabilities::VIEW_ANALYTICS,
            'lvt-online-exam-analytics',
            array(new AnalyticsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Nhập / Xuất', 'lvt-online-exam'),
            __('Nhập / Xuất', 'lvt-online-exam'),
            Capabilities::IMPORT_EXPORT,
            'lvt-online-exam-import-export',
            array(new ImportExportPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Thư viện công khai', 'lvt-online-exam'),
            __('Thư viện công khai', 'lvt-online-exam'),
            Capabilities::VIEW_PUBLIC_LIBRARY,
            'lvt-online-exam-library',
            array(new LibraryPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            $connectionsLabel,
            $connectionsLabel,
            Capabilities::ACCESS_DASHBOARD,
            'lvt-online-exam-connections',
            array(new ConnectionsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Hồ sơ cá nhân', 'lvt-online-exam'),
            __('Hồ sơ cá nhân', 'lvt-online-exam'),
            Capabilities::ACCESS_DASHBOARD,
            'lvt-online-exam-profile',
            array(new ProfilePageController(), 'render')
        );
    }
}
