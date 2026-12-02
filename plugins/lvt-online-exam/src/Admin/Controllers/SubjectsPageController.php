<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class SubjectsPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::MANAGE_QUESTIONS) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage subjects.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/subjects.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>Subjects</h1></div>';
    }
}
