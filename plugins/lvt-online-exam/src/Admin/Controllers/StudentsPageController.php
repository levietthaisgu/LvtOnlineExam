<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class StudentsPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::MANAGE_STUDENTS) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage students.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/students.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>' . esc_html__('Học sinh', 'lvt-online-exam') . '</h1></div>';
    }
}
