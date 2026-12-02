<?php
/**
 * @var array<string, mixed> $content
 * @var array<string, mixed> $general
 */
if (!defined('ABSPATH')) {
    exit;
}
$logo = (string) ($content['logo_url'] ?? '');
$links = is_array($content['links'] ?? null) ? $content['links'] : array();
$social = is_array($content['social'] ?? null) ? $content['social'] : array();
?>
<footer class="loe-lp-footer" id="loe-footer">
    <div class="loe-lp-container loe-lp-footer__grid">
        <div class="loe-lp-footer__brand">
            <?php if ($logo !== '') : ?>
                <img src="<?php echo esc_url($logo); ?>" alt="" class="loe-lp-footer__logo" />
            <?php else : ?>
                <strong class="loe-lp-footer__name"><?php echo esc_html((string) ($general['site_name'] ?? 'LVT Online Exam')); ?></strong>
            <?php endif; ?>
            <div class="loe-lp-footer__desc"><?php echo wp_kses_post((string) ($content['description'] ?? '')); ?></div>
        </div>
        <div class="loe-lp-footer__contact">
            <?php if (!empty($content['email'])) : ?>
                <p><a href="mailto:<?php echo esc_attr((string) $content['email']); ?>"><?php echo esc_html((string) $content['email']); ?></a></p>
            <?php endif; ?>
            <?php if (!empty($content['phone'])) : ?>
                <p><?php echo esc_html((string) $content['phone']); ?></p>
            <?php endif; ?>
            <?php if (!empty($content['address'])) : ?>
                <p><?php echo esc_html((string) $content['address']); ?></p>
            <?php endif; ?>
        </div>
        <div class="loe-lp-footer__links">
            <ul>
                <?php foreach ($links as $item) :
                    if (!is_array($item) || empty($item['enabled'])) {
                        continue;
                    }
                    ?>
                    <li><a href="<?php echo esc_url((string) ($item['href'] ?? '#')); ?>"><?php echo esc_html((string) ($item['label'] ?? '')); ?></a></li>
                <?php endforeach; ?>
            </ul>
            <ul class="loe-lp-footer__social">
                <?php foreach ($social as $item) :
                    if (!is_array($item) || empty($item['enabled']) || empty($item['href'])) {
                        continue;
                    }
                    ?>
                    <li><a href="<?php echo esc_url((string) $item['href']); ?>" rel="noopener noreferrer" target="_blank"><?php echo esc_html((string) ($item['label'] ?? '')); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="loe-lp-container loe-lp-footer__copy">
        <p><?php echo esc_html((string) ($content['copyright'] ?? '')); ?></p>
    </div>
</footer>
