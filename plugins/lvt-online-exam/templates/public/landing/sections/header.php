<?php
/**
 * @var array<string, mixed> $content
 * @var array<string, mixed> $general
 */
if (!defined('ABSPATH')) {
    exit;
}
$site = (string) ($content['site_name'] ?? $general['site_name'] ?? 'LVT Online Exam');
$logo = (string) ($content['logo_url'] ?? '');
$menu = is_array($content['menu'] ?? null) ? $content['menu'] : array();
$bg = (string) ($content['bg_color'] ?? '');
$text = (string) ($content['text_color'] ?? '');
$style = '';
if ($bg !== '') {
    $style .= 'background:' . esc_attr($bg) . ';';
}
if ($text !== '') {
    $style .= 'color:' . esc_attr($text) . ';';
}
?>
<header class="loe-lp-header" id="loe-header" style="<?php echo $style; ?>">
    <div class="loe-lp-container loe-lp-header__inner">
        <a class="loe-lp-brand" href="#loe-hero">
            <?php if ($logo !== '') : ?>
                <img class="loe-lp-brand__logo" src="<?php echo esc_url($logo); ?>" alt="<?php echo esc_attr($site); ?>" />
            <?php else : ?>
                <span class="loe-lp-brand__mark" aria-hidden="true">LVT</span>
            <?php endif; ?>
            <span class="loe-lp-brand__name"><?php echo esc_html($site); ?></span>
        </a>
        <button type="button" class="loe-lp-nav-toggle" aria-expanded="false" aria-controls="loe-lp-nav" data-loe-lp-nav-toggle>
            <span class="visually-hidden"><?php echo esc_html__('Menu', 'lvt-online-exam'); ?></span>
            <span></span><span></span><span></span>
        </button>
        <nav class="loe-lp-nav" id="loe-lp-nav">
            <ul class="loe-lp-nav__list">
                <?php foreach ($menu as $item) :
                    if (!is_array($item) || empty($item['enabled'])) {
                        continue;
                    }
                    ?>
                    <li><a href="<?php echo esc_url((string) ($item['href'] ?? '#')); ?>"><?php echo esc_html((string) ($item['label'] ?? '')); ?></a></li>
                <?php endforeach; ?>
            </ul>
            <div class="loe-lp-nav__actions">
                <?php
                $loginUrl = trim((string) ($content['login_url'] ?? ''));
                if ($loginUrl === '' || str_starts_with($loginUrl, '#')) {
                    $loginUrl = wp_login_url(admin_url());
                }
                ?>
                <a class="loe-lp-btn loe-lp-btn--ghost" href="<?php echo esc_url($loginUrl); ?>">
                    <?php echo esc_html((string) ($content['login_text'] ?? __('Đăng nhập', 'lvt-online-exam'))); ?>
                </a>
                <a class="loe-lp-btn loe-lp-btn--primary" href="#loe-cta">
                    <?php echo esc_html((string) ($content['register_text'] ?? __('Đăng ký', 'lvt-online-exam'))); ?>
                </a>
            </div>
        </nav>
    </div>
</header>
