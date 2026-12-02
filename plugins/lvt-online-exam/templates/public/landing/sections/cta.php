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
$formTitle = (string) ($content['form_title'] ?? __('Đăng ký giáo viên', 'lvt-online-exam'));
$formEnabled = !isset($content['form_enabled']) || !empty($content['form_enabled']);
?>
<section class="loe-lp-cta" id="loe-cta" style="<?php echo $style; ?>" data-loe-reveal>
    <div class="loe-lp-container loe-lp-cta__grid">
        <div class="loe-lp-cta__copy">
            <h2><?php echo esc_html((string) ($content['heading'] ?? '')); ?></h2>
            <div class="loe-lp-cta__desc"><?php echo wp_kses_post((string) ($content['description'] ?? '')); ?></div>
            <?php if (!empty($content['button_text'])) : ?>
                <a class="loe-lp-btn loe-lp-btn--light loe-lp-btn--lg" href="#loe-register-form">
                    <?php echo esc_html((string) $content['button_text']); ?>
                </a>
            <?php endif; ?>
        </div>
        <?php if ($formEnabled) : ?>
            <div class="loe-lp-cta__form-wrap" id="loe-register-form">
                <form class="loe-lp-register" id="loe-lp-register-form" novalidate>
                    <h3 class="loe-lp-register__title"><?php echo esc_html($formTitle); ?></h3>
                    <p class="loe-lp-register__hint"><?php echo esc_html__('Đăng ký sẽ được Super Admin duyệt trước khi tạo tài khoản.', 'lvt-online-exam'); ?></p>
                    <div class="loe-lp-register__alert" id="loe-lp-register-alert" hidden></div>
                    <label class="loe-lp-register__field">
                        <span><?php echo esc_html__('Họ và tên', 'lvt-online-exam'); ?> *</span>
                        <input type="text" name="full_name" required maxlength="191" autocomplete="name" />
                    </label>
                    <label class="loe-lp-register__field">
                        <span><?php echo esc_html__('Số điện thoại', 'lvt-online-exam'); ?> *</span>
                        <input type="tel" name="phone" required maxlength="20" autocomplete="tel" />
                    </label>
                    <label class="loe-lp-register__field">
                        <span><?php echo esc_html__('Email', 'lvt-online-exam'); ?></span>
                        <input type="email" name="email" maxlength="191" autocomplete="email" />
                    </label>
                    <label class="loe-lp-register__field">
                        <span><?php echo esc_html__('Nội dung', 'lvt-online-exam'); ?></span>
                        <textarea name="message" rows="3" maxlength="2000"></textarea>
                    </label>
                    <label class="loe-lp-register__hp" aria-hidden="true">
                        <span>Company</span>
                        <input type="text" name="company" tabindex="-1" autocomplete="off" />
                    </label>
                    <button type="submit" class="loe-lp-btn loe-lp-btn--primary loe-lp-btn--lg loe-lp-register__submit">
                        <?php echo esc_html__('Gửi đăng ký', 'lvt-online-exam'); ?>
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>
