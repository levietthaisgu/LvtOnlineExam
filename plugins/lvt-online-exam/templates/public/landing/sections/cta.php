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
$formTitle = (string) ($content['form_title'] ?? __('Đăng ký tài khoản', 'lvt-online-exam'));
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
                    <p class="loe-lp-register__hint"><?php echo esc_html__('Chọn loại tài khoản. Super Admin sẽ duyệt và tạo mật khẩu cho bạn.', 'lvt-online-exam'); ?></p>
                    <div class="loe-lp-register__alert" id="loe-lp-register-alert" hidden></div>

                    <fieldset class="loe-lp-register__roles">
                        <legend><?php echo esc_html__('Bạn là…', 'lvt-online-exam'); ?></legend>
                        <div class="loe-lp-role-cards" role="radiogroup" aria-label="<?php echo esc_attr__('Chọn vai trò', 'lvt-online-exam'); ?>">
                            <label class="loe-lp-role-card is-selected">
                                <input type="radio" name="requested_role" value="teacher" checked />
                                <span class="loe-lp-role-card__icon loe-lp-role-card__icon--teacher" aria-hidden="true"></span>
                                <span class="loe-lp-role-card__title"><?php echo esc_html__('Tôi là giáo viên', 'lvt-online-exam'); ?></span>
                                <span class="loe-lp-role-card__desc"><?php echo esc_html__('Quản lý lớp, ngân hàng câu hỏi và đề thi tại trường/trung tâm.', 'lvt-online-exam'); ?></span>
                            </label>
                            <label class="loe-lp-role-card">
                                <input type="radio" name="requested_role" value="tutor" />
                                <span class="loe-lp-role-card__icon loe-lp-role-card__icon--tutor" aria-hidden="true"></span>
                                <span class="loe-lp-role-card__title"><?php echo esc_html__('Tôi là gia sư', 'lvt-online-exam'); ?></span>
                                <span class="loe-lp-role-card__desc"><?php echo esc_html__('Dạy kèm, nhóm học và theo dõi kết quả học viên.', 'lvt-online-exam'); ?></span>
                            </label>
                            <label class="loe-lp-role-card">
                                <input type="radio" name="requested_role" value="parent" />
                                <span class="loe-lp-role-card__icon loe-lp-role-card__icon--parent" aria-hidden="true"></span>
                                <span class="loe-lp-role-card__title"><?php echo esc_html__('Tôi là phụ huynh', 'lvt-online-exam'); ?></span>
                                <span class="loe-lp-role-card__desc"><?php echo esc_html__('Quản lý hồ sơ con, tạo bài luyện và kết nối giáo viên/gia sư.', 'lvt-online-exam'); ?></span>
                            </label>
                        </div>
                    </fieldset>

                    <div class="loe-lp-register__grid">
                        <label class="loe-lp-register__field">
                            <span><?php echo esc_html__('Họ và tên', 'lvt-online-exam'); ?> *</span>
                            <input type="text" name="full_name" required maxlength="191" autocomplete="name" />
                        </label>
                        <label class="loe-lp-register__field">
                            <span><?php echo esc_html__('Số điện thoại', 'lvt-online-exam'); ?> *</span>
                            <input type="tel" name="phone" required maxlength="20" autocomplete="tel" />
                        </label>
                        <label class="loe-lp-register__field loe-lp-register__field--full">
                            <span><?php echo esc_html__('Email', 'lvt-online-exam'); ?></span>
                            <input type="email" name="email" maxlength="191" autocomplete="email" />
                        </label>
                    </div>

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
