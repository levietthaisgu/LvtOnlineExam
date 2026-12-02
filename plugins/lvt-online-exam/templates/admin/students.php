<?php
/**
 * Students admin UI — driven by REST via loeAdmin.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="students">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1"><?php echo esc_html__('Học sinh', 'lvt-online-exam'); ?></h1>
                <p class="text-muted mb-0"><?php echo esc_html__('Danh sách học sinh và gán vào lớp.', 'lvt-online-exam'); ?></p>
            </div>
            <div class="loe-list-toolbar loe-list-toolbar--top">
                <button type="button" class="btn btn-primary" id="loe-student-new"><?php echo esc_html__('Thêm học sinh', 'lvt-online-exam'); ?></button>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-2 align-items-end" id="loe-student-filters">
                    <div class="col-md-4">
                        <label class="form-label" for="loe-student-search"><?php echo esc_html__('Tìm kiếm', 'lvt-online-exam'); ?></label>
                        <input type="search" class="form-control" id="loe-student-search" placeholder="<?php echo esc_attr__('Tên, mã, email…', 'lvt-online-exam'); ?>" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="loe-student-class-filter"><?php echo esc_html__('Lớp', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-student-class-filter">
                            <option value=""><?php echo esc_html__('Tất cả lớp', 'lvt-online-exam'); ?></option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-success loe-btn-filter">
                            <span class="dashicons dashicons-search" aria-hidden="true"></span>
                            <?php echo esc_html__('Lọc', 'lvt-online-exam'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div id="loe-alert" class="alert d-none" role="alert"></div>

        <div class="card">
            <div class="table-responsive loe-grid-wrap">
                <table class="table loe-grid mb-0 align-middle" id="loe-student-table">
                    <thead>
                        <tr>
                            <th class="loe-grid-stt" scope="col"><?php echo esc_html__('STT', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="name" scope="col"><?php echo esc_html__('Họ tên', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="code" scope="col"><?php echo esc_html__('Mã HS', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="email" scope="col"><?php echo esc_html__('Email', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="phone" scope="col"><?php echo esc_html__('SĐT', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="class" scope="col"><?php echo esc_html__('Lớp', 'lvt-online-exam'); ?></th>
                            <th class="text-end loe-grid-actions" scope="col"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="loe-student-rows">
                        <tr><td colspan="7" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="small text-muted" id="loe-student-meta"></span>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-student-prev" disabled>&laquo;</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-student-next" disabled>&raquo;</button>
                </div>
            </div>
        </div>
        <div class="loe-list-toolbar loe-list-toolbar--bottom" aria-label="<?php echo esc_attr__('Thao tác danh sách', 'lvt-online-exam'); ?>"></div>
    </div>

    <div class="modal fade" id="loe-student-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="loe-student-form">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="loe-student-modal-title"><?php echo esc_html__('Thêm học sinh', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="loe-student-id" value="" />
                    <div class="mb-3">
                        <label class="form-label" for="loe-student-name"><?php echo esc_html__('Họ tên', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-student-name" required maxlength="191" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loe-student-code"><?php echo esc_html__('Mã học sinh', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-student-code" maxlength="64" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loe-student-email"><?php echo esc_html__('Email', 'lvt-online-exam'); ?></label>
                        <input type="email" class="form-control" id="loe-student-email" maxlength="191" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loe-student-phone"><?php echo esc_html__('Số điện thoại', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-student-phone" maxlength="32" />
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="loe-student-class"><?php echo esc_html__('Gán vào lớp (tuỳ chọn)', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-student-class">
                            <option value=""><?php echo esc_html__('— Không gán —', 'lvt-online-exam'); ?></option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo esc_html__('Hủy', 'lvt-online-exam'); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo esc_html__('Lưu', 'lvt-online-exam'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
