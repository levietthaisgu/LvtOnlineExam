<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="sa-questions">
    <div class="container-fluid py-3">
        <h1 class="h3 mb-1"><?php echo esc_html__('Ngân hàng câu hỏi hệ thống', 'lvt-online-exam'); ?></h1>
        <p class="text-muted mb-4"><?php echo esc_html__('Xem tất cả câu hỏi và kiểm duyệt thư viện công khai.', 'lvt-online-exam'); ?></p>
        <div class="card mb-3"><div class="card-body">
            <form class="row g-2 align-items-end" id="loe-sa-q-filters">
                <div class="col-md-3"><input type="search" class="form-control" id="loe-sa-q-search" placeholder="<?php echo esc_attr__('Nội dung…', 'lvt-online-exam'); ?>" /></div>
                <div class="col-md-2"><select class="form-select" id="loe-sa-q-vis"><option value=""><?php echo esc_html__('Chia sẻ', 'lvt-online-exam'); ?></option><option value="private"><?php echo esc_html__('Riêng tư', 'lvt-online-exam'); ?></option><option value="public"><?php echo esc_html__('Công khai', 'lvt-online-exam'); ?></option></select></div>
                <div class="col-md-2"><select class="form-select" id="loe-sa-q-mod"><option value=""><?php echo esc_html__('Kiểm duyệt', 'lvt-online-exam'); ?></option><option value="pending"><?php echo esc_html__('Chờ duyệt', 'lvt-online-exam'); ?></option><option value="approved"><?php echo esc_html__('Đã duyệt', 'lvt-online-exam'); ?></option><option value="rejected"><?php echo esc_html__('Từ chối', 'lvt-online-exam'); ?></option><option value="hidden"><?php echo esc_html__('Đã ẩn', 'lvt-online-exam'); ?></option></select></div>
                <div class="col-md-2"><select class="form-select" id="loe-sa-q-type"><option value=""><?php echo esc_html__('Loại', 'lvt-online-exam'); ?></option><option value="multiple"><?php echo esc_html__('Trắc nghiệm 1 đáp án', 'lvt-online-exam'); ?></option><option value="multi"><?php echo esc_html__('Nhiều đáp án', 'lvt-online-exam'); ?></option><option value="true_false"><?php echo esc_html__('Đúng / Sai', 'lvt-online-exam'); ?></option><option value="fill"><?php echo esc_html__('Điền khuyết', 'lvt-online-exam'); ?></option><option value="essay"><?php echo esc_html__('Tự luận', 'lvt-online-exam'); ?></option></select></div>
                <div class="col-auto"><button class="btn btn-success loe-btn-filter" type="submit"><span class="dashicons dashicons-search" aria-hidden="true"></span> <?php echo esc_html__('Lọc', 'lvt-online-exam'); ?></button></div>
            </form>
        </div></div>
        <div id="loe-alert" class="alert d-none" role="alert"></div>
        <div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
            <thead><tr><th><?php echo esc_html__('Câu hỏi', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('GV', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Loại', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Chia sẻ', 'lvt-online-exam'); ?></th><th><?php echo esc_html__('Kiểm duyệt', 'lvt-online-exam'); ?></th><th class="text-end"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th></tr></thead>
            <tbody id="loe-sa-q-rows"><tr><td colspan="6" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr></tbody>
        </table></div>
        <div class="card-footer d-flex justify-content-between"><span class="small text-muted" id="loe-sa-q-meta"></span>
            <div class="btn-group"><button type="button" class="btn btn-sm btn-outline-secondary" id="loe-sa-q-prev" disabled>&laquo;</button><button type="button" class="btn btn-sm btn-outline-secondary" id="loe-sa-q-next" disabled>&raquo;</button></div>
        </div></div>
    </div>
</div>
