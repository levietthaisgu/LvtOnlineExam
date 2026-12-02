<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="sa-activity">
    <div class="container-fluid py-3">
        <h1 class="h3 mb-1"><?php echo esc_html__('Nhật ký hoạt động', 'lvt-online-exam'); ?></h1>
        <div id="loe-alert" class="alert d-none" role="alert"></div>
        <div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
            <thead><tr><th><?php echo esc_html__('Thời gian', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Actor', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Hành động', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Chi tiết', 'lvt-online-exam'); ?></th></tr></thead>
            <tbody id="loe-sa-activity-rows"><tr><td colspan="4" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr></tbody>
        </table></div></div>
    </div>
</div>
