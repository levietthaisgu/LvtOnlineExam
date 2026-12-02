<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin;

use LVT\OnlineExam\Admin\Controllers\DashboardPlaceholderController;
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
    }
}
