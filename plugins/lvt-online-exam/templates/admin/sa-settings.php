<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="sa-settings">
    <div class="container-fluid py-3">
        <h1 class="h3 mb-1"><?php echo esc_html__('Cài đặt chia sẻ câu hỏi', 'lvt-online-exam'); ?></h1>
        <div id="loe-alert" class="alert d-none" role="alert"></div>
        <div class="card"><div class="card-body" style="max-width:36rem">
            <form id="loe-sa-settings-form">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="loe-sa-manual-mod" />
                    <label class="form-check-label" for="loe-sa-manual-mod"><?php echo esc_html__('Duyệt thủ công câu hỏi Public (mặc định bật)', 'lvt-online-exam'); ?></label>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo esc_html__('Lưu', 'lvt-online-exam'); ?></button>
            </form>
        </div></div>
    </div>
</div>
