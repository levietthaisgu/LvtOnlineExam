<?php

declare(strict_types=1);

namespace LVT\OnlineExam;

use LVT\OnlineExam\Admin\Menu;
use LVT\OnlineExam\Auth\AuthHooks;
use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Core\Assets;
use LVT\OnlineExam\Core\Container;
use LVT\OnlineExam\Core\Hooks;
use LVT\OnlineExam\Database\Migrator;
use LVT\OnlineExam\Modules\Landing\LandingService;
use LVT\OnlineExam\PublicSite\ExamRoutes;
use LVT\OnlineExam\PublicSite\LandingRoutes;
use LVT\OnlineExam\Rest\RestServiceProvider;

/**
 * Plugin bootstrap.
 */
final class Plugin
{
    private static ?self $instance = null;

    private Container $container;

    private function __construct()
    {
        $this->container = new Container();
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function container(): Container
    {
        return $this->container;
    }

    public static function activate(): void
    {
        Roles::install();
        (new Migrator())->migrate();
        if (!get_option('loe_installed_at')) {
            add_option('loe_installed_at', gmdate('Y-m-d H:i:s'), '', false);
        }
        (new LandingService())->ensureDefaults();
        flush_rewrite_rules();
    }

    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }

    public function boot(): void
    {
        load_plugin_textdomain('lvt-online-exam', false, dirname(LOE_PLUGIN_BASENAME) . '/languages');

        (new Migrator())->maybeMigrate();
        Roles::ensureCapabilities();

        $hooks = new Hooks();
        $hooks->register(new Assets());
        $hooks->register(new RestServiceProvider());
        $hooks->register(new Menu());
        $hooks->register(new ExamRoutes());
        $hooks->register(new LandingRoutes());
        $hooks->register(new AuthHooks());
        $hooks->boot();

        (new LandingService())->ensureDefaults();

        // Flush after rewrite registration on init (priority 10).
        add_action('init', static function (): void {
            if (get_option('loe_rewrite_version') !== 'landing-1') {
                flush_rewrite_rules(false);
                update_option('loe_rewrite_version', 'landing-1', false);
            }
        }, 99);
    }
}
