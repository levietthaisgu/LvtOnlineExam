<?php
/**
 * Exams admin UI.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="exams">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1"><?php echo esc_html__('Đề thi', 'lvt-online-exam'); ?></h1>
                <p class="text-muted mb-0"><?php echo esc_html__('Tạo đề, gắn câu hỏi, gán lớp và xuất bản.', 'lvt-online-exam'); ?></p>
            </div>
            <div class="loe-list-toolbar loe-list-toolbar--top">
                <button type="button" class="btn btn-primary" id="loe-exam-new"><?php echo esc_html__('Thêm đề thi', 'lvt-online-exam'); ?></button>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-2 align-items-end" id="loe-exam-filters">
                    <div class="col-md-4">
                        <label class="form-label" for="loe-exam-search"><?php echo esc_html__('Tìm kiếm', 'lvt-online-exam'); ?></label>
                        <input type="search" class="form-control" id="loe-exam-search" placeholder="<?php echo esc_attr__('Tiêu đề hoặc slug…', 'lvt-online-exam'); ?>" />
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="loe-exam-status-filter"><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-exam-status-filter">
                            <option value=""><?php echo esc_html__('Tất cả', 'lvt-online-exam'); ?></option>
                            <option value="draft"><?php echo esc_html__('Nháp', 'lvt-online-exam'); ?></option>
                            <option value="published"><?php echo esc_html__('Đã xuất bản', 'lvt-online-exam'); ?></option>
                            <option value="closed"><?php echo esc_html__('Đã đóng', 'lvt-online-exam'); ?></option>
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
                <table class="table loe-grid mb-0 align-middle" id="loe-exam-table">
                    <thead>
                        <tr>
                            <th class="loe-grid-stt" scope="col"><?php echo esc_html__('STT', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="title" scope="col"><?php echo esc_html__('Đề thi', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="slug" scope="col"><?php echo esc_html__('Slug', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="questions" scope="col"><?php echo esc_html__('Câu hỏi', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="score" scope="col"><?php echo esc_html__('Tổng điểm', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="status" scope="col"><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></th>
                            <th class="text-end loe-grid-actions" scope="col"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="loe-exam-rows">
                        <tr><td colspan="7" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="small text-muted" id="loe-exam-meta"></span>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-exam-prev" disabled>&laquo;</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-exam-next" disabled>&raquo;</button>
                </div>
            </div>
        </div>
        <div class="loe-list-toolbar loe-list-toolbar--bottom" aria-label="<?php echo esc_attr__('Thao tác danh sách', 'lvt-online-exam'); ?>"></div>
    </div>

    <div class="modal fade" id="loe-exam-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form class="modal-content" id="loe-exam-form">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="loe-exam-modal-title"><?php echo esc_html__('Thêm đề thi', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="loe-exam-id" value="" />
                    <div class="mb-3">
                        <label class="form-label" for="loe-exam-title"><?php echo esc_html__('Tiêu đề', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-exam-title" required maxlength="255" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loe-exam-description"><?php echo esc_html__('Mô tả', 'lvt-online-exam'); ?></label>
                        <textarea class="form-control" id="loe-exam-description" rows="2"></textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label" for="loe-exam-subject"><?php echo esc_html__('Môn', 'lvt-online-exam'); ?></label>
                            <select class="form-select" id="loe-exam-subject">
                                <option value=""><?php echo esc_html__('— Không —', 'lvt-online-exam'); ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="loe-exam-duration"><?php echo esc_html__('Thời gian (phút)', 'lvt-online-exam'); ?></label>
                            <input type="number" min="1" class="form-control" id="loe-exam-duration" />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="loe-exam-pass"><?php echo esc_html__('Điểm đạt', 'lvt-online-exam'); ?></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="loe-exam-pass" />
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="loe-exam-class"><?php echo esc_html__('Gán lớp (tuỳ chọn)', 'lvt-online-exam'); ?></label>
                            <select class="form-select" id="loe-exam-class">
                                <option value=""><?php echo esc_html__('— Không —', 'lvt-online-exam'); ?></option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end gap-3 pb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="loe-exam-shuffle-q" />
                                <label class="form-check-label" for="loe-exam-shuffle-q"><?php echo esc_html__('Xáo câu hỏi', 'lvt-online-exam'); ?></label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="loe-exam-shuffle-o" />
                                <label class="form-check-label" for="loe-exam-shuffle-o"><?php echo esc_html__('Xáo đáp án', 'lvt-online-exam'); ?></label>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0"><?php echo esc_html__('Câu hỏi trong đề', 'lvt-online-exam'); ?></label>
                        <span class="small text-muted" id="loe-exam-selected-meta">0 câu</span>
                    </div>
                    <div class="border rounded p-2" style="max-height:16rem; overflow:auto" id="loe-exam-question-picker">
                        <div class="text-muted small"><?php echo esc_html__('Đang tải ngân hàng câu hỏi…', 'lvt-online-exam'); ?></div>
                    </div>
                </div>
                <div class="modal-footer flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary me-auto" data-bs-dismiss="modal"><?php echo esc_html__('Hủy', 'lvt-online-exam'); ?></button>
                    <button type="button" class="btn btn-outline-success d-none" id="loe-exam-publish"><?php echo esc_html__('Xuất bản', 'lvt-online-exam'); ?></button>
                    <button type="button" class="btn btn-outline-warning d-none" id="loe-exam-close"><?php echo esc_html__('Đóng đề', 'lvt-online-exam'); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo esc_html__('Lưu', 'lvt-online-exam'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>
