<?php
/**
 * Classes admin UI — driven by REST via loeAdmin.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="classes">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1"><?php echo esc_html__('Lớp học', 'lvt-online-exam'); ?></h1>
                <p class="text-muted mb-0"><?php echo esc_html__('Quản lý lớp học thuộc sở hữu giáo viên.', 'lvt-online-exam'); ?></p>
            </div>
            <div class="loe-list-toolbar loe-list-toolbar--top">
                <button type="button" class="btn btn-primary" id="loe-class-new"><?php echo esc_html__('Thêm lớp', 'lvt-online-exam'); ?></button>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-2 align-items-end" id="loe-class-filters">
                    <div class="col-md-5">
                        <label class="form-label" for="loe-class-search"><?php echo esc_html__('Tìm kiếm', 'lvt-online-exam'); ?></label>
                        <input type="search" class="form-control" id="loe-class-search" placeholder="<?php echo esc_attr__('Tên, mã, năm học…', 'lvt-online-exam'); ?>" />
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="loe-class-status"><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-class-status">
                            <option value=""><?php echo esc_html__('Tất cả', 'lvt-online-exam'); ?></option>
                            <option value="active"><?php echo esc_html__('Đang hoạt động', 'lvt-online-exam'); ?></option>
                            <option value="archived"><?php echo esc_html__('Đã lưu trữ', 'lvt-online-exam'); ?></option>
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
                <table class="table loe-grid mb-0 align-middle" id="loe-class-table">
                    <thead>
                        <tr>
                            <th class="loe-grid-stt" scope="col"><?php echo esc_html__('STT', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="name" scope="col"><?php echo esc_html__('Tên lớp', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="code" scope="col"><?php echo esc_html__('Mã', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="year" scope="col"><?php echo esc_html__('Năm học', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="students" scope="col"><?php echo esc_html__('HS', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="status" scope="col"><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></th>
                            <th class="text-end loe-grid-actions" scope="col"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="loe-class-rows">
                        <tr><td colspan="7" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="small text-muted" id="loe-class-meta"></span>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-class-prev" disabled>&laquo;</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-class-next" disabled>&raquo;</button>
                </div>
            </div>
        </div>
        <div class="loe-list-toolbar loe-list-toolbar--bottom" aria-label="<?php echo esc_attr__('Thao tác danh sách', 'lvt-online-exam'); ?>"></div>
    </div>

    <div class="modal fade" id="loe-class-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="loe-class-form">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="loe-class-modal-title"><?php echo esc_html__('Thêm lớp', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="loe-class-id" value="" />
                    <div class="mb-3">
                        <label class="form-label" for="loe-class-name"><?php echo esc_html__('Tên lớp', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-class-name" required maxlength="191" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loe-class-code"><?php echo esc_html__('Mã lớp', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-class-code" maxlength="64" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loe-class-year"><?php echo esc_html__('Năm học', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-class-year" maxlength="32" placeholder="2025-2026" />
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="loe-class-form-status"><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-class-form-status">
                            <option value="active"><?php echo esc_html__('Đang hoạt động', 'lvt-online-exam'); ?></option>
                            <option value="archived"><?php echo esc_html__('Đã lưu trữ', 'lvt-online-exam'); ?></option>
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
