<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="sa-dashboard">
    <div class="container-fluid py-3">
        <h1 class="h3 mb-1"><?php echo esc_html__('Super Admin — Tổng quan', 'lvt-online-exam'); ?></h1>
        <p class="text-muted mb-4"><?php echo esc_html__('Thống kê toàn hệ thống.', 'lvt-online-exam'); ?></p>
        <div id="loe-alert" class="alert d-none" role="alert"></div>
        <div class="row g-3" id="loe-sa-kpis">
            <div class="col-12 text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></div>
        </div>
    </div>
</div>
