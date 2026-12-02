<?php
/**
 * Grading admin UI — teacher reviews attempts and grades essays.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="grading">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1"><?php echo esc_html__('Chấm bài', 'lvt-online-exam'); ?></h1>
                <p class="text-muted mb-0"><?php echo esc_html__('Xem bài làm và chấm câu tự luận.', 'lvt-online-exam'); ?></p>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-2 align-items-end" id="loe-grade-filters">
                    <div class="col-md-6">
                        <label class="form-label" for="loe-grade-exam"><?php echo esc_html__('Đề thi', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-grade-exam" required>
                            <option value=""><?php echo esc_html__('— Chọn đề —', 'lvt-online-exam'); ?></option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-outline-secondary w-100"><?php echo esc_html__('Tải bài', 'lvt-online-exam'); ?></button>
                    </div>
                </form>
            </div>
        </div>

        <div id="loe-alert" class="alert d-none" role="alert"></div>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th><?php echo esc_html__('Học sinh', 'lvt-online-exam'); ?></th>
                            <th><?php echo esc_html__('Mã / Lớp', 'lvt-online-exam'); ?></th>
                            <th><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></th>
                            <th><?php echo esc_html__('Điểm', 'lvt-online-exam'); ?></th>
                            <th><?php echo esc_html__('Tự luận chờ', 'lvt-online-exam'); ?></th>
                            <th><?php echo esc_html__('Nộp lúc', 'lvt-online-exam'); ?></th>
                            <th class="text-end"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="loe-grade-rows">
                        <tr><td colspan="7" class="text-muted"><?php echo esc_html__('Chọn đề thi để xem bài làm.', 'lvt-online-exam'); ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="small text-muted" id="loe-grade-meta"></span>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-grade-prev" disabled>&laquo;</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-grade-next" disabled>&raquo;</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="loe-grade-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="loe-grade-modal-title"><?php echo esc_html__('Chi tiết bài làm', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="loe-grade-detail">
                    <div class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo esc_html__('Đóng', 'lvt-online-exam'); ?></button>
                </div>
            </div>
        </div>
    </div>
</div>
