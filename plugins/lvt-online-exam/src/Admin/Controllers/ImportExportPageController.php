<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class ImportExportPageController
{
    public function render(): void
    {
        if (!current_user_can(Capabilities::IMPORT_EXPORT) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to import/export data.', 'lvt-online-exam'));
        }

        $template = LOE_PLUGIN_DIR . 'templates/admin/import-export.php';
        if (is_readable($template)) {
            include $template;
            return;
        }

        echo '<div class="wrap"><h1>' . esc_html__('Nhập / Xuất', 'lvt-online-exam') . '</h1></div>';
    }
}
