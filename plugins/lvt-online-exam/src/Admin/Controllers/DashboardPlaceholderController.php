<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Migrator;

/**
 * Foundation admin shell — no business CRUD.
 */
final class DashboardPlaceholderController
{
    public function render(): void
    {
        if (!current_user_can(\LVT\OnlineExam\Permissions\Capabilities::ACCESS_DASHBOARD)
            && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'lvt-online-exam'));
        }

        $auth = new TeacherAuth();
        $migrator = new Migrator();
        $tables = $migrator->status();
        $okCount = count(array_filter($tables));
        $me = $auth->mePayload();

        $template = LOE_PLUGIN_DIR . 'templates/admin/foundation.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>LVT Online Exam</h1></div>';
    }
}
