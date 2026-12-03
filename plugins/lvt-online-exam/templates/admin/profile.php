<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="profile">
    <div class="container-fluid py-3">
        <h1 class="h3 mb-1"><?php echo esc_html__('Hồ sơ cá nhân', 'lvt-online-exam'); ?></h1>
        <p class="text-muted mb-4"><?php echo esc_html__('Bổ sung thông tin chuyên môn (không bắt buộc). Vai trò tài khoản không thể tự đổi tại đây.', 'lvt-online-exam'); ?></p>
        <div id="loe-alert" class="alert d-none" role="alert"></div>
        <div class="card">
            <div class="card-body">
                <form id="loe-profile-form" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="loe-profile-name"><?php echo esc_html__('Họ và tên', 'lvt-online-exam'); ?></label>
                        <input type="text" class="form-control" id="loe-profile-name" maxlength="191" required />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="loe-profile-phone"><?php echo esc_html__('Số điện thoại', 'lvt-online-exam'); ?></label>
                        <input type="tel" class="form-control" id="loe-profile-phone" maxlength="20" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?php echo esc_html__('Email', 'lvt-online-exam'); ?></label>
                        <input type="email" class="form-control" id="loe-profile-email" disabled />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label"><?php echo esc_html__('Vai trò', 'lvt-online-exam'); ?></label>
                        <input type="text" class="form-control" id="loe-profile-role" disabled />
                    </div>
                    <div class="col-12"><hr class="my-2" /></div>
                    <div class="col-12" id="loe-profile-extra"></div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><?php echo esc_html__('Lưu hồ sơ', 'lvt-online-exam'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
