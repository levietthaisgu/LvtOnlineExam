<?php
/**
 * @var array<string, mixed> $content
 */
if (!defined('ABSPATH')) {
    exit;
}
$items = is_array($content['items'] ?? null) ? $content['items'] : array();
?>
<section class="loe-lp-section loe-lp-benefits" id="loe-benefits" data-loe-reveal>
    <div class="loe-lp-container">
        <header class="loe-lp-section__head">
            <h2><?php echo esc_html((string) ($content['heading'] ?? '')); ?></h2>
            <p><?php echo wp_kses_post((string) ($content['description'] ?? '')); ?></p>
        </header>
        <ul class="loe-lp-benefits__grid">
            <?php foreach ($items as $item) :
                if (!is_array($item) || empty($item['enabled'])) {
                    continue;
                }
                $icon = sanitize_html_class((string) ($item['icon'] ?? 'check'));
                ?>
                <li class="loe-lp-benefit" data-icon="<?php echo esc_attr($icon); ?>">
                    <span class="loe-lp-benefit__icon" aria-hidden="true"></span>
                    <h3><?php echo esc_html((string) ($item['title'] ?? '')); ?></h3>
                    <p><?php echo wp_kses_post((string) ($item['description'] ?? '')); ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
