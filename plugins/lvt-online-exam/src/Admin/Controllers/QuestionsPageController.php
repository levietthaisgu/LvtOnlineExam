<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class QuestionsPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::MANAGE_QUESTIONS) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage questions.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/questions.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>' . esc_html__('Câu hỏi', 'lvt-online-exam') . '</h1></div>';
    }
}
