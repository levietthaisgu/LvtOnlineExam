<?php
/**
 * @var array<string, mixed> $content
 */
if (!defined('ABSPATH')) {
    exit;
}
$bgColor = (string) ($content['bg_color'] ?? '');
$bgImage = (string) ($content['bg_image_url'] ?? '');
$image = (string) ($content['image_url'] ?? '');
$image2 = (string) ($content['image_secondary_url'] ?? '');
$pos = (string) ($content['content_position'] ?? 'left');
$imgPos = (string) ($content['image_position'] ?? 'right');
$style = '';
if ($bgColor !== '') {
    $style .= 'background-color:' . esc_attr($bgColor) . ';';
}
if ($bgImage !== '') {
    $style .= 'background-image:url(' . esc_url($bgImage) . ');';
}
$layoutClass = 'loe-lp-hero--' . sanitize_html_class($pos);
if ($imgPos === 'left') {
    $layoutClass .= ' loe-lp-hero--media-left';
} elseif ($imgPos === 'none') {
    $layoutClass .= ' loe-lp-hero--media-none';
}
?>
<section class="loe-lp-hero <?php echo esc_attr($layoutClass); ?>" id="loe-hero" style="<?php echo $style; ?>" data-loe-reveal>
    <div class="loe-lp-hero__wash" aria-hidden="true"></div>
    <div class="loe-lp-container loe-lp-hero__grid">
        <div class="loe-lp-hero__copy">
            <?php if (!empty($content['badge'])) : ?>
                <p class="loe-lp-hero__badge"><?php echo esc_html((string) $content['badge']); ?></p>
            <?php endif; ?>
            <h1 class="loe-lp-hero__title"><?php echo esc_html((string) ($content['heading'] ?? '')); ?></h1>
            <div class="loe-lp-hero__desc"><?php echo wp_kses_post((string) ($content['description'] ?? '')); ?></div>
            <div class="loe-lp-hero__cta">
                <?php if (!empty($content['cta1_text'])) : ?>
                    <a class="loe-lp-btn loe-lp-btn--primary loe-lp-btn--lg" href="<?php echo esc_url((string) ($content['cta1_url'] ?? '#')); ?>">
                        <?php echo esc_html((string) $content['cta1_text']); ?>
                    </a>
                <?php endif; ?>
                <?php if (!empty($content['cta2_text'])) : ?>
                    <a class="loe-lp-btn loe-lp-btn--outline loe-lp-btn--lg" href="<?php echo esc_url((string) ($content['cta2_url'] ?? '#')); ?>">
                        <?php echo esc_html((string) $content['cta2_text']); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($imgPos !== 'none') : ?>
            <div class="loe-lp-hero__media" aria-hidden="<?php echo $image === '' ? 'true' : 'false'; ?>">
                <?php if ($image !== '') : ?>
                    <img class="loe-lp-hero__img" src="<?php echo esc_url($image); ?>" alt="" />
                <?php else : ?>
                    <div class="loe-lp-hero__placeholder">
                        <div class="loe-lp-hero__panel">
                            <span class="loe-lp-hero__panel-label"><?php echo esc_html__('Ngân hàng câu hỏi', 'lvt-online-exam'); ?></span>
                            <strong>248</strong>
                        </div>
                        <div class="loe-lp-hero__panel loe-lp-hero__panel--accent">
                            <span class="loe-lp-hero__panel-label"><?php echo esc_html__('Đề đang mở', 'lvt-online-exam'); ?></span>
                            <strong>12</strong>
                        </div>
                        <div class="loe-lp-hero__panel">
                            <span class="loe-lp-hero__panel-label"><?php echo esc_html__('Lượt làm hôm nay', 'lvt-online-exam'); ?></span>
                            <strong>86</strong>
                        </div>
                    </div>
                <?php endif; ?>
                <?php if ($image2 !== '') : ?>
                    <img class="loe-lp-hero__img-secondary" src="<?php echo esc_url($image2); ?>" alt="" />
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
