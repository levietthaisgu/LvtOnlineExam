<?php
/**
 * Public Landing Page entry.
 *
 * @var array<string, mixed> $payload
 * @var bool $isPreview
 */

if (!defined('ABSPATH')) {
    exit;
}

/** @var array<string, mixed> $payload */
$payload = isset($payload) && is_array($payload) ? $payload : array();
$isPreview = !empty($isPreview);
$general = is_array($payload['general'] ?? null) ? $payload['general'] : array();
$sections = is_array($payload['sections'] ?? null) ? $payload['sections'] : array();

usort($sections, static function (array $a, array $b): int {
    return ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0));
});

$enabled = array();
foreach ($sections as $section) {
    if (!is_array($section) || empty($section['enabled'])) {
        continue;
    }
    $enabled[] = $section;
}

$siteName = (string) ($general['site_name'] ?? 'LVT Online Exam');
$seoTitle = (string) ($general['seo_title'] ?? $siteName);
$seoDesc = (string) ($general['seo_description'] ?? '');
$primary = (string) ($general['primary_color'] ?? '#0B6BCB');
$secondary = (string) ($general['secondary_color'] ?? '#0A4F8A');
$font = (string) ($general['font_family'] ?? 'Manrope');
$container = (string) ($general['container_width'] ?? '1120px');
$faviconUrl = (string) ($general['favicon_url'] ?? '');
$ogUrl = (string) ($general['og_image_url'] ?? '');

$fontHref = match ($font) {
    'Plus Jakarta Sans' => 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
    'Source Sans 3' => 'https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&display=swap',
    'IBM Plex Sans' => 'https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap',
    default => 'https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap',
};

$asset = static function (string $rel): string {
    return esc_url(LOE_PLUGIN_URL . 'assets/landing-page/' . ltrim($rel, '/') . '?ver=' . rawurlencode(LOE_VERSION));
};

include LOE_PLUGIN_DIR . 'templates/public/landing/layout.php';
