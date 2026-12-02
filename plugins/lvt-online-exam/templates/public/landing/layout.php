<?php
/**
 * Landing layout shell.
 *
 * @var string $seoTitle
 * @var string $seoDesc
 * @var string $siteName
 * @var string $primary
 * @var string $secondary
 * @var string $font
 * @var string $container
 * @var string $faviconUrl
 * @var string $ogUrl
 * @var string $fontHref
 * @var callable $asset
 * @var bool $isPreview
 * @var list<array<string, mixed>> $enabled
 * @var array<string, mixed> $general
 */

if (!defined('ABSPATH')) {
    exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo esc_html($seoTitle); ?></title>
    <?php if ($seoDesc !== '') : ?>
        <meta name="description" content="<?php echo esc_attr($seoDesc); ?>" />
    <?php endif; ?>
    <meta property="og:title" content="<?php echo esc_attr($seoTitle); ?>" />
    <?php if ($seoDesc !== '') : ?>
        <meta property="og:description" content="<?php echo esc_attr($seoDesc); ?>" />
    <?php endif; ?>
    <?php if ($ogUrl !== '') : ?>
        <meta property="og:image" content="<?php echo esc_url($ogUrl); ?>" />
    <?php endif; ?>
    <?php if ($faviconUrl !== '') : ?>
        <link rel="icon" href="<?php echo esc_url($faviconUrl); ?>" />
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="<?php echo esc_url($fontHref); ?>" />
    <link rel="stylesheet" href="<?php echo $asset('css/landing-page.css'); ?>" />
    <link rel="stylesheet" href="<?php echo $asset('css/landing-page-responsive.css'); ?>" />
    <style id="loe-lp-theme">
        .loe-lp {
            --loe-lp-primary: <?php echo esc_attr($primary); ?>;
            --loe-lp-secondary: <?php echo esc_attr($secondary); ?>;
            --loe-lp-font: "<?php echo esc_attr($font); ?>", system-ui, sans-serif;
            --loe-lp-container: <?php echo esc_attr($container); ?>;
            --loe-lp-header-bg: <?php echo esc_attr((string) ($general['header_bg'] ?? '#ffffff')); ?>;
            --loe-lp-footer-bg: <?php echo esc_attr((string) ($general['footer_bg'] ?? '#0B1F33')); ?>;
        }
    </style>
</head>
<body class="loe-lp<?php echo $isPreview ? ' loe-lp--preview' : ''; ?>" data-loe-rest="<?php echo esc_url(rest_url('loe/v1')); ?>">
<?php if ($isPreview) : ?>
    <div class="loe-lp-preview-banner" role="status"><?php echo esc_html__('Bản xem trước (Draft) — chỉ Super Admin thấy.', 'lvt-online-exam'); ?></div>
<?php endif; ?>

<?php
foreach ($enabled as $section) {
    $key = (string) ($section['key'] ?? '');
    $content = is_array($section['content'] ?? null) ? $section['content'] : array();
    $file = LOE_PLUGIN_DIR . 'templates/public/landing/sections/' . $key . '.php';
    if (is_readable($file)) {
        include $file;
    }
}
?>

<script src="<?php echo $asset('js/landing-page.js'); ?>" defer></script>
</body>
</html>
