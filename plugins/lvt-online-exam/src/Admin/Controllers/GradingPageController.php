<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class GradingPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::GRADE_ATTEMPTS) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to grade attempts.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/grading.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>Grading</h1></div>';
    }
}
