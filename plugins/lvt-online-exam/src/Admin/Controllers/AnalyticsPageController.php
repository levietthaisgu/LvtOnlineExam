<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class AnalyticsPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::VIEW_ANALYTICS) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to view analytics.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/analytics.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>Analytics</h1></div>';
    }
}
