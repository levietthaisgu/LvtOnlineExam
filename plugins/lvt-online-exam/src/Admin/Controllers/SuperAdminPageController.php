<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Admin\Controllers;

use LVT\OnlineExam\Permissions\Capabilities;

final class SuperAdminPageController
{
    public function renderDashboard(): void
    {
        $this->guard();
        $this->includeTemplate('sa-dashboard.php');
    }

    public function renderTeachers(): void
    {
        $this->guard();
        $this->includeTemplate('sa-teachers.php');
    }

    public function renderQuestions(): void
    {
        $this->guard();
        $this->includeTemplate('sa-questions.php');
    }

    public function renderActivity(): void
    {
        $this->guard();
        $this->includeTemplate('sa-activity.php');
    }

    public function renderSettings(): void
    {
        $this->guard();
        $this->includeTemplate('sa-settings.php');
    }

    public function renderLanding(): void
    {
        $this->guard();
        $this->includeTemplate('sa-landing.php');
    }

    public function renderRegistrations(): void
    {
        $this->guard();
        $this->includeTemplate('sa-registrations.php');
    }

    public function renderRoleChanges(): void
    {
        $this->guard();
        $this->includeTemplate('sa-role-changes.php');
    }

    private function guard(): void
    {
        if (!current_user_can(Capabilities::MANAGE_TEACHERS) && !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access Super Admin.', 'lvt-online-exam'));
        }
    }

    private function includeTemplate(string $file): void
    {
        $template = LOE_PLUGIN_DIR . 'templates/admin/' . $file;
        if (is_readable($template)) {
            include $template;
            return;
        }
        echo '<div class="wrap"><h1>Super Admin</h1></div>';
    }
}
