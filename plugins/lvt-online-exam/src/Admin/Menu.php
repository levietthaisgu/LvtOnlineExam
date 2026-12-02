<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin;

use LVT\OnlineExam\Admin\Controllers\ClassesPageController;
use LVT\OnlineExam\Admin\Controllers\DashboardPlaceholderController;
use LVT\OnlineExam\Admin\Controllers\StudentsPageController;
use LVT\OnlineExam\Admin\Controllers\ExamsPageController;
use LVT\OnlineExam\Admin\Controllers\AnalyticsPageController;
use LVT\OnlineExam\Admin\Controllers\GradingPageController;
use LVT\OnlineExam\Admin\Controllers\ImportExportPageController;
use LVT\OnlineExam\Admin\Controllers\QuestionsPageController;
use LVT\OnlineExam\Admin\Controllers\SubjectsPageController;
use LVT\OnlineExam\Core\Registerable;
use LVT\OnlineExam\Permissions\Capabilities;

final class Menu implements Registerable
{
    public function register(): void
    {
        add_action('admin_menu', array($this, 'addMenu'));
    }

    public function addMenu(): void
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

        add_submenu_page(
            'lvt-online-exam',
            __('Foundation', 'lvt-online-exam'),
            __('Foundation', 'lvt-online-exam'),
            Capabilities::ACCESS_DASHBOARD,
            'lvt-online-exam',
            array(new DashboardPlaceholderController(), 'render')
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
    }
}
