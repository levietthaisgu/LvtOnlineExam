<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class ClassesPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::MANAGE_CLASSES) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage classes.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/classes.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>' . esc_html__('Lớp học', 'lvt-online-exam') . '</h1></div>';
    }
}
