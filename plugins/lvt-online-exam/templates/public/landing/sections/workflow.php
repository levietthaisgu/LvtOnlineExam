<?php
/**
 * @var array<string, mixed> $content
 */
if (!defined('ABSPATH')) {
    exit;
}
$items = is_array($content['items'] ?? null) ? $content['items'] : array();
$activeItems = array();
foreach ($items as $item) {
    if (is_array($item) && !empty($item['enabled'])) {
        $activeItems[] = $item;
    }
}
?>
<section class="loe-lp-section loe-lp-workflow" id="loe-workflow" data-loe-reveal>
    <div class="loe-lp-container">
        <header class="loe-lp-section__head">
            <h2><?php echo esc_html((string) ($content['heading'] ?? '')); ?></h2>
            <p><?php echo wp_kses_post((string) ($content['description'] ?? '')); ?></p>
        </header>
        <div class="loe-lp-workflow__layout" data-loe-workflow>
            <ol class="loe-lp-workflow__steps" role="tablist">
                <?php foreach ($activeItems as $i => $item) :
                    $icon = sanitize_html_class((string) ($item['icon'] ?? 'edit'));
                    ?>
                    <li>
                        <button type="button"
                            class="loe-lp-workflow__step<?php echo $i === 0 ? ' is-active' : ''; ?>"
                            role="tab"
                            aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>"
                            data-step="<?php echo (int) $i; ?>">
                            <span class="loe-lp-workflow__num"><?php echo (int) ($i + 1); ?></span>
                            <span class="loe-lp-workflow__step-body">
                                <strong><?php echo esc_html((string) ($item['title'] ?? '')); ?></strong>
                                <span><?php echo wp_kses_post((string) ($item['description'] ?? '')); ?></span>
                            </span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ol>
            <div class="loe-lp-workflow__stage">
                <?php foreach ($activeItems as $i => $item) :
                    $img = (string) ($item['image_url'] ?? '');
                    ?>
                    <div class="loe-lp-workflow__panel<?php echo $i === 0 ? ' is-active' : ''; ?>" data-panel="<?php echo (int) $i; ?>" role="tabpanel">
                        <?php if ($img !== '') : ?>
                            <img src="<?php echo esc_url($img); ?>" alt="" />
                        <?php else : ?>
                            <div class="loe-lp-workflow__placeholder">
                                <span class="loe-lp-workflow__placeholder-step"><?php echo esc_html(sprintf(/* translators: step */ __('Bước %d', 'lvt-online-exam'), $i + 1)); ?></span>
                                <p><?php echo esc_html((string) ($item['title'] ?? '')); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
