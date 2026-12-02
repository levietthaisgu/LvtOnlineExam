<?php
/**
 * Plugin Name: LVT Online Exam
 * Description: Tổ chức kiểm tra trực tuyến — Super Admin + Public Question Library.
 * Version: 1.0.0-super-admin
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * Author: LVT
 * Text Domain: lvt-online-exam
 * Domain Path: /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('LOE_VERSION', '1.0.0-super-admin');
define('LOE_DB_VERSION', 2);
define('LOE_PLUGIN_FILE', __FILE__);
define('LOE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LOE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LOE_PLUGIN_BASENAME', plugin_basename(__FILE__));

require_once LOE_PLUGIN_DIR . 'src/Autoloader.php';
\LVT\OnlineExam\Autoloader::register();

register_activation_hook(__FILE__, static function (): void {
    \LVT\OnlineExam\Plugin::activate();
});

register_deactivation_hook(__FILE__, static function (): void {
    \LVT\OnlineExam\Plugin::deactivate();
});

add_action('plugins_loaded', static function (): void {
    \LVT\OnlineExam\Plugin::instance()->boot();
});
