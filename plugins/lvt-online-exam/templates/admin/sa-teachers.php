<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="sa-teachers">
    <div class="container-fluid py-3">
        <h1 class="h3 mb-1"><?php echo esc_html__('Quản lý giáo viên', 'lvt-online-exam'); ?></h1>
        <p class="text-muted mb-4"><?php echo esc_html__('Danh sách, khóa/mở khóa, đặt lại mật khẩu (WP).', 'lvt-online-exam'); ?></p>
        <div class="card mb-3"><div class="card-body">
            <form class="row g-2 align-items-end" id="loe-sa-teacher-filters">
                <div class="col-md-4"><label class="form-label"><?php echo esc_html__('Tìm kiếm', 'lvt-online-exam'); ?></label><input type="search" class="form-control" id="loe-sa-teacher-search" /></div>
                <div class="col-md-3"><label class="form-label"><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></label>
                    <select class="form-select" id="loe-sa-teacher-status"><option value=""><?php echo esc_html__('Tất cả', 'lvt-online-exam'); ?></option><option value="active"><?php echo esc_html__('Active', 'lvt-online-exam'); ?></option><option value="suspended"><?php echo esc_html__('Suspended', 'lvt-online-exam'); ?></option><option value="archived"><?php echo esc_html__('Archived', 'lvt-online-exam'); ?></option></select>
                </div>
                <div class="col-auto"><button class="btn btn-success loe-btn-filter" type="submit"><span class="dashicons dashicons-search" aria-hidden="true"></span> <?php echo esc_html__('Lọc', 'lvt-online-exam'); ?></button></div>
            </form>
        </div></div>
        <div id="loe-alert" class="alert d-none" role="alert"></div>
        <div class="card"><div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead><tr>
                    <th>#</th><th><?php echo esc_html__('Họ tên', 'lvt-online-exam'); ?></th><th>Username</th><th>Email</th><th><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Thống kê', 'lvt-online-exam'); ?></th><th class="text-end"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th>
                </tr></thead>
                <tbody id="loe-sa-teacher-rows"><tr><td colspan="7" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr></tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between"><span class="small text-muted" id="loe-sa-teacher-meta"></span>
            <div class="btn-group"><button type="button" class="btn btn-sm btn-outline-secondary" id="loe-sa-teacher-prev" disabled>&laquo;</button><button type="button" class="btn btn-sm btn-outline-secondary" id="loe-sa-teacher-next" disabled>&raquo;</button></div>
        </div></div>
    </div>
    <div class="modal fade" id="loe-sa-teacher-modal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title h5"><?php echo esc_html__('Chi tiết giáo viên', 'lvt-online-exam'); ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body" id="loe-sa-teacher-detail"></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo esc_html__('Đóng', 'lvt-online-exam'); ?></button></div>
    </div></div></div>
</div>
