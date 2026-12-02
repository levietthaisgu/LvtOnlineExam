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
use LVT\OnlineExam\Admin\Controllers\QuestionsPageController;
use LVT\OnlineExam\Admin\Controllers\SubjectsPageController;
use LVT\OnlineExam\Admin\Controllers\SuperAdminPageController;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Core\Registerable;
use LVT\OnlineExam\Permissions\Capabilities;

/**
 * Separate WP admin menus for Super Admin vs Teacher.
 * SA never sees teacher operational menus.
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

        $this->addTeacherMenu();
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

        // Same slug as parent — title only; omit callback to avoid double-render.
        add_submenu_page(
            'lvt-online-exam-sa',
            __('Tổng quan', 'lvt-online-exam'),
            __('Tổng quan', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa'
        );

        add_submenu_page(
            'lvt-online-exam-sa',
            __('Giáo viên', 'lvt-online-exam'),
            __('Giáo viên', 'lvt-online-exam'),
            Capabilities::MANAGE_TEACHERS,
            'lvt-online-exam-sa-teachers',
            array($sa, 'renderTeachers')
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
            __('Đăng ký giáo viên', 'lvt-online-exam'),
            __('Đăng ký giáo viên', 'lvt-online-exam'),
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

    private function addTeacherMenu(): void
    {
        add_menu_page(
            __('LVT Online Exam', 'lvt-online-exam'),
            __('LVT Online Exam', 'lvt-online-exam'),
            Capabilities::ACCESS_DASHBOARD,
            'lvt-online-exam',
            array(new DashboardPlaceholderController(), 'render'),
            'dashicons-welcome-learn-more',
            58
        );

        // Same slug as parent — title only; omit callback to avoid double-render.
        add_submenu_page(
            'lvt-online-exam',
            __('Foundation', 'lvt-online-exam'),
            __('Foundation', 'lvt-online-exam'),
            Capabilities::ACCESS_DASHBOARD,
            'lvt-online-exam'
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Classes', 'lvt-online-exam'),
            __('Classes', 'lvt-online-exam'),
            Capabilities::MANAGE_CLASSES,
            'lvt-online-exam-classes',
            array(new ClassesPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Students', 'lvt-online-exam'),
            __('Students', 'lvt-online-exam'),
            Capabilities::MANAGE_STUDENTS,
            'lvt-online-exam-students',
            array(new StudentsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Subjects', 'lvt-online-exam'),
            __('Subjects', 'lvt-online-exam'),
            Capabilities::MANAGE_QUESTIONS,
            'lvt-online-exam-subjects',
            array(new SubjectsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Questions', 'lvt-online-exam'),
            __('Questions', 'lvt-online-exam'),
            Capabilities::MANAGE_QUESTIONS,
            'lvt-online-exam-questions',
            array(new QuestionsPageController(), 'render')
        );

        add_submenu_page(
            'lvt-online-exam',
            __('Exams', 'lvt-online-exam'),
            __('Exams', 'lvt-online-exam'),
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
            __('Import / Export', 'lvt-online-exam'),
            __('Import / Export', 'lvt-online-exam'),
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
            __('Kết nối giáo viên', 'lvt-online-exam'),
            __('Kết nối giáo viên', 'lvt-online-exam'),
            Capabilities::ACCESS_DASHBOARD,
            'lvt-online-exam-connections',
            array(new ConnectionsPageController(), 'render')
        );
    }
}
