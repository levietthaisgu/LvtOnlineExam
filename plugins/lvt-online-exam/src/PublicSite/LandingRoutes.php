<?php

declare(strict_types=1);

namespace LVT\OnlineExam\PublicSite;

use LVT\OnlineExam\Core\Registerable;
use LVT\OnlineExam\Modules\Landing\LandingService;

/**
 * Public Landing Page at /loe/ (and optional front page).
 */
final class LandingRoutes implements Registerable
{
    private static bool $fromPath = false;

    private LandingService $landing;

    public function __construct(?LandingService $landing = null)
    {
        $this->landing = $landing ?? new LandingService();
    }

    public function register(): void
    {
        add_action('init', array($this, 'addRewrite'));
        add_action('init', array($this, 'capturePath'), 0);
        add_filter('query_vars', array($this, 'queryVars'));
        add_action('template_redirect', array($this, 'render'), 0);
    }

    public function addRewrite(): void
    {
        add_rewrite_rule('^loe/?$', 'index.php?loe_landing=1', 'top');
    }

    public function capturePath(): void
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : '';
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?? '');
        $path = trim($path, '/');
        if ($path === 'loe') {
            self::$fromPath = true;
        }
    }

    /**
     * @param list<string> $vars
     * @return list<string>
     */
    public function queryVars(array $vars): array
    {
        $vars[] = 'loe_landing';

        return $vars;
    }

    public function render(): void
    {
        $isLanding = (string) get_query_var('loe_landing') === '1' || self::$fromPath;
        if (!$isLanding && isset($_GET['loe_landing'])) {
            $isLanding = true;
        }

        if (!$isLanding && is_front_page() && $this->landing->shouldReplaceFrontPage()) {
            // Do not hijack when an exam slug is present.
            if (get_query_var('loe_exam_slug')) {
                return;
            }
            $isLanding = true;
        }

        if (!$isLanding) {
            return;
        }

        $wantPreview = isset($_GET['loe_lp_preview']) && (string) $_GET['loe_lp_preview'] === '1';
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash((string) $_GET['_wpnonce'])) : '';
        $view = $this->landing->resolvePublicView($wantPreview, $nonce);
        $payload = $view['payload'];
        $isPreview = $view['is_preview'];

        status_header(200);
        if ($isPreview) {
            nocache_headers();
        }

        $template = LOE_PLUGIN_DIR . 'templates/public/landing/index.php';
        if (is_readable($template)) {
            include $template;
            exit;
        }

        wp_die(esc_html__('Landing template missing.', 'lvt-online-exam'));
    }
}
