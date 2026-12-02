<?php
/**
 * @var array<string, mixed> $content
 */
if (!defined('ABSPATH')) {
    exit;
}
$bg = (string) ($content['bg_color'] ?? '');
$bgImg = (string) ($content['bg_image_url'] ?? '');
$style = '';
if ($bg !== '') {
    $style .= 'background-color:' . esc_attr($bg) . ';';
}
if ($bgImg !== '') {
    $style .= 'background-image:url(' . esc_url($bgImg) . ');';
}
?>
<section class="loe-lp-cta" id="loe-cta" style="<?php echo $style; ?>" data-loe-reveal>
    <div class="loe-lp-container loe-lp-cta__inner">
        <h2><?php echo esc_html((string) ($content['heading'] ?? '')); ?></h2>
        <div class="loe-lp-cta__desc"><?php echo wp_kses_post((string) ($content['description'] ?? '')); ?></div>
        <?php if (!empty($content['button_text'])) : ?>
            <a class="loe-lp-btn loe-lp-btn--light loe-lp-btn--lg" href="<?php echo esc_url((string) ($content['button_url'] ?? '#')); ?>">
                <?php echo esc_html((string) $content['button_text']); ?>
            </a>
        <?php endif; ?>
    </div>
</section>
