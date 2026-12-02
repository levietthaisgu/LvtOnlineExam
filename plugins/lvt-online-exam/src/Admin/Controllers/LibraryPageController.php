<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class LibraryPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::VIEW_PUBLIC_LIBRARY) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to view the public library.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/library.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>Question Library</h1></div>';
    }
}
