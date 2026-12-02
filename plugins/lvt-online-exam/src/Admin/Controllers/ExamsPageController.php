<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class ExamsPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::MANAGE_EXAMS) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage exams.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/exams.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>' . esc_html__('Đề thi', 'lvt-online-exam') . '</h1></div>';
    }
}
