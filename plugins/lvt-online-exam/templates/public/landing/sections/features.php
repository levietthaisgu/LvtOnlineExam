<?php
/**
 * @var array<string, mixed> $content
 */
if (!defined('ABSPATH')) {
    exit;
}
$items = is_array($content['items'] ?? null) ? $content['items'] : array();
?>
<section class="loe-lp-section loe-lp-features" id="loe-features" data-loe-reveal>
    <div class="loe-lp-container">
        <header class="loe-lp-section__head">
            <h2><?php echo esc_html((string) ($content['heading'] ?? '')); ?></h2>
            <p><?php echo wp_kses_post((string) ($content['description'] ?? '')); ?></p>
        </header>
        <ul class="loe-lp-features__grid">
            <?php foreach ($items as $item) :
                if (!is_array($item) || empty($item['enabled'])) {
                    continue;
                }
                $icon = sanitize_html_class((string) ($item['icon'] ?? 'file'));
                $img = (string) ($item['image_url'] ?? '');
                $link = (string) ($item['link'] ?? '');
                ?>
                <li class="loe-lp-feature" data-icon="<?php echo esc_attr($icon); ?>">
                    <?php if ($img !== '') : ?>
                        <img class="loe-lp-feature__img" src="<?php echo esc_url($img); ?>" alt="" />
                    <?php else : ?>
                        <span class="loe-lp-feature__icon" aria-hidden="true"></span>
                    <?php endif; ?>
                    <h3><?php echo esc_html((string) ($item['title'] ?? '')); ?></h3>
                    <p><?php echo wp_kses_post((string) ($item['description'] ?? '')); ?></p>
                    <?php if ($link !== '') : ?>
                        <a class="loe-lp-feature__link" href="<?php echo esc_url($link); ?>"><?php echo esc_html__('Xem thêm', 'lvt-online-exam'); ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
