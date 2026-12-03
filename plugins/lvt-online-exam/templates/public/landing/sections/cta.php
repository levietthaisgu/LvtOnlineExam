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
                    <p class="loe-lp-register__hint"><?php echo esc_html__('Chọn đúng một vai trò. Super Admin sẽ duyệt trước khi kích hoạt tài khoản.', 'lvt-online-exam'); ?></p>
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
                            <span><?php echo esc_html__('Email', 'lvt-online-exam'); ?> *</span>
                            <input type="email" name="email" required maxlength="191" autocomplete="email" />
                        </label>
                        <label class="loe-lp-register__field">
                            <span><?php echo esc_html__('Mật khẩu', 'lvt-online-exam'); ?> *</span>
                            <input type="password" name="password" required minlength="8" maxlength="128" autocomplete="new-password" />
                        </label>
                        <label class="loe-lp-register__field">
                            <span><?php echo esc_html__('Số điện thoại', 'lvt-online-exam'); ?> *</span>
                            <input type="tel" name="phone" required maxlength="20" autocomplete="tel" />
                        </label>
                    </div>

                    <div class="loe-lp-register__role-fields" data-role-panel="teacher">
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Trường / trung tâm', 'lvt-online-exam'); ?></span><input type="text" name="school" maxlength="191" /></label>
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Môn giảng dạy', 'lvt-online-exam'); ?></span><input type="text" name="subjects" maxlength="191" /></label>
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Cấp học', 'lvt-online-exam'); ?></span><input type="text" name="grades" maxlength="191" /></label>
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Kinh nghiệm', 'lvt-online-exam'); ?></span><input type="text" name="experience" maxlength="191" /></label>
                        <label class="loe-lp-register__field loe-lp-register__field--full"><span><?php echo esc_html__('Giới thiệu bản thân', 'lvt-online-exam'); ?></span><textarea name="bio" rows="2" maxlength="2000"></textarea></label>
                    </div>

                    <div class="loe-lp-register__role-fields" data-role-panel="tutor" hidden>
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Môn giảng dạy', 'lvt-online-exam'); ?></span><input type="text" name="subjects" maxlength="191" /></label>
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Cấp học', 'lvt-online-exam'); ?></span><input type="text" name="grades" maxlength="191" /></label>
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Khu vực dạy', 'lvt-online-exam'); ?></span><input type="text" name="area" maxlength="191" /></label>
                        <label class="loe-lp-register__field">
                            <span><?php echo esc_html__('Hình thức dạy', 'lvt-online-exam'); ?></span>
                            <select name="teach_mode">
                                <option value=""><?php echo esc_html__('— Chọn —', 'lvt-online-exam'); ?></option>
                                <option value="online"><?php echo esc_html__('Online', 'lvt-online-exam'); ?></option>
                                <option value="offline"><?php echo esc_html__('Trực tiếp', 'lvt-online-exam'); ?></option>
                                <option value="both"><?php echo esc_html__('Cả hai', 'lvt-online-exam'); ?></option>
                            </select>
                        </label>
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Học phí tham khảo', 'lvt-online-exam'); ?></span><input type="text" name="fee" maxlength="64" /></label>
                        <label class="loe-lp-register__field"><span><?php echo esc_html__('Kinh nghiệm', 'lvt-online-exam'); ?></span><input type="text" name="experience" maxlength="191" /></label>
                        <label class="loe-lp-register__field loe-lp-register__field--full"><span><?php echo esc_html__('Giới thiệu bản thân', 'lvt-online-exam'); ?></span><textarea name="bio" rows="2" maxlength="2000"></textarea></label>
                    </div>

                    <div class="loe-lp-register__role-fields" data-role-panel="parent" hidden>
                        <label class="loe-lp-register__field loe-lp-register__field--full"><span><?php echo esc_html__('Địa chỉ', 'lvt-online-exam'); ?></span><input type="text" name="address" maxlength="255" /></label>
                        <p class="loe-lp-register__note"><?php echo esc_html__('Thông tin con có thể bổ sung sau khi đăng ký.', 'lvt-online-exam'); ?></p>
                    </div>

                    <label class="loe-lp-register__field loe-lp-register__field--full">
                        <span><?php echo esc_html__('Ghi chú thêm', 'lvt-online-exam'); ?></span>
                        <textarea name="message" rows="2" maxlength="2000"></textarea>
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
