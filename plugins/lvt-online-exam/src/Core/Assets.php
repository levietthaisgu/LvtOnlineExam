<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Core;

/**
 * Admin assets — Bootstrap 5 on plugin screens only.
 */
final class Assets implements Registerable
{
    public function register(): void
    {
        add_action('admin_enqueue_scripts', array($this, 'enqueueAdmin'));
    }

    public function enqueueAdmin(string $hook): void
    {
        if (!str_contains($hook, 'lvt-online-exam')) {
            return;
        }

        wp_enqueue_style(
            'loe-bootstrap',
            'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
            array(),
            '5.3.3'
        );
        wp_enqueue_script(
            'loe-bootstrap',
            'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
            array(),
            '5.3.3',
            true
        );
        wp_enqueue_style(
            'loe-admin',
            LOE_PLUGIN_URL . 'assets/admin/css/admin.css',
            array('loe-bootstrap'),
            LOE_VERSION
        );
        wp_enqueue_script(
            'loe-admin',
            LOE_PLUGIN_URL . 'assets/admin/js/admin.js',
            array('loe-bootstrap'),
            LOE_VERSION,
            true
        );

        wp_localize_script(
            'loe-admin',
            'loeAdmin',
            array(
                'restUrl' => esc_url_raw(rest_url('loe/v1')),
                'siteUrl' => esc_url_raw(home_url('/')),
                'nonce' => wp_create_nonce('wp_rest'),
                'version' => LOE_VERSION,
            )
        );

        if (str_contains($hook, 'lvt-online-exam-sa-landing')) {
            wp_enqueue_media();
            wp_enqueue_script(
                'loe-landing-editor',
                LOE_PLUGIN_URL . 'assets/landing-page/js/landing-page-editor.js',
                array('loe-admin', 'jquery'),
                LOE_VERSION,
                true
            );
        }
    }
}
