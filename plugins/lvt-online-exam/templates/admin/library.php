<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="library">
    <div class="container-fluid py-3">
        <h1 class="h3 mb-1"><?php echo esc_html__('Thư viện câu hỏi công khai', 'lvt-online-exam'); ?></h1>
        <p class="text-muted mb-4"><?php echo esc_html__('Tìm, xem trước và sao chép câu hỏi đã được duyệt.', 'lvt-online-exam'); ?></p>
        <div class="card mb-3"><div class="card-body">
            <form class="row g-2 align-items-end" id="loe-lib-filters">
                <div class="col-md-5"><input type="search" class="form-control" id="loe-lib-search" placeholder="<?php echo esc_attr__('Nội dung…', 'lvt-online-exam'); ?>" /></div>
                <div class="col-md-3"><select class="form-select" id="loe-lib-type"><option value=""><?php echo esc_html__('Tất cả loại', 'lvt-online-exam'); ?></option><option value="multiple">multiple</option><option value="multi">multi</option><option value="true_false">true_false</option><option value="fill">fill</option><option value="essay">essay</option></select></div>
                <div class="col-auto"><button class="btn btn-success loe-btn-filter" type="submit"><span class="dashicons dashicons-search" aria-hidden="true"></span> <?php echo esc_html__('Tìm', 'lvt-online-exam'); ?></button></div>
            </form>
        </div></div>
        <div id="loe-alert" class="alert d-none" role="alert"></div>
        <div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
            <thead><tr><th><?php echo esc_html__('Câu hỏi', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Người chia sẻ', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Loại', 'lvt-online-exam'); ?></th><th class="text-end"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th></tr></thead>
            <tbody id="loe-lib-rows"><tr><td colspan="4" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr></tbody>
        </table></div>
        <div class="card-footer d-flex justify-content-between"><span class="small text-muted" id="loe-lib-meta"></span>
            <div class="btn-group"><button type="button" class="btn btn-sm btn-outline-secondary" id="loe-lib-prev" disabled>&laquo;</button><button type="button" class="btn btn-sm btn-outline-secondary" id="loe-lib-next" disabled>&raquo;</button></div>
        </div></div>
    </div>
    <div class="modal fade" id="loe-lib-modal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title h5"><?php echo esc_html__('Xem trước', 'lvt-online-exam'); ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body" id="loe-lib-detail"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo esc_html__('Đóng', 'lvt-online-exam'); ?></button>
            <button type="button" class="btn btn-primary" id="loe-lib-copy"><?php echo esc_html__('Sử dụng câu hỏi', 'lvt-online-exam'); ?></button>
        </div>
    </div></div></div>
</div>
