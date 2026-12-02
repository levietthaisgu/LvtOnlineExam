<?php

declare(strict_types=1);

namespace LVT\OnlineExam\PublicSite;

use LVT\OnlineExam\Core\Registerable;

/**
 * Public rewrite /loe/exam/{slug} for student exam UI.
 */
final class ExamRoutes implements Registerable
{
    private static ?string $slugFromPath = null;

    public function register(): void
    {
        add_action('init', array($this, 'addRewrite'));
        add_action('init', array($this, 'capturePathSlug'), 0);
        add_filter('query_vars', array($this, 'queryVars'));
        add_action('template_redirect', array($this, 'render'), 0);
    }

    public function addRewrite(): void
    {
        add_rewrite_rule('^loe/exam/([^/]+)/?', 'index.php?loe_exam_slug=$matches[1]', 'top');
    }

    public function capturePathSlug(): void
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?? '');
        $path = trim($path, '/');
        if (preg_match('#(?:^|/)loe/exam/([^/]+)/?$#', $path, $matches)) {
            self::$slugFromPath = sanitize_title($matches[1]);
        }
    }

    /**
     * @param list<string> $vars
     * @return list<string>
     */
    public function queryVars(array $vars): array
    {
        $vars[] = 'loe_exam_slug';

        return $vars;
    }

    public function render(): void
    {
        $slug = get_query_var('loe_exam_slug');
        if (!is_string($slug) || $slug === '') {
            if (isset($_GET['loe_exam_slug'])) {
                $slug = sanitize_title(wp_unslash((string) $_GET['loe_exam_slug']));
            } else {
                $slug = self::$slugFromPath ?? '';
            }
        }

        if (!is_string($slug) || $slug === '') {
            return;
        }

        status_header(200);
        nocache_headers();

        $template = LOE_PLUGIN_DIR . 'templates/public/exam.php';
        if (is_readable($template)) {
            include $template;
            exit;
        }

        wp_die(esc_html__('Exam template missing.', 'lvt-online-exam'));
    }
}
