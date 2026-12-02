<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class ConnectionsPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::ACCESS_DASHBOARD)) {
            wp_die(esc_html__('You do not have permission to access connections.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/connections.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>Connections</h1></div>';
    }
}
