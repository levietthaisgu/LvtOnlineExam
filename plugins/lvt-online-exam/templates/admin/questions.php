<?php
/**
 * Questions bank admin UI.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="questions">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1"><?php echo esc_html__('Câu hỏi', 'lvt-online-exam'); ?></h1>
                <p class="text-muted mb-0"><?php echo esc_html__('Ngân hàng câu hỏi theo môn / chủ đề.', 'lvt-online-exam'); ?></p>
            </div>
            <div class="loe-list-toolbar loe-list-toolbar--top">
                <button type="button" class="btn btn-primary" id="loe-question-new"><?php echo esc_html__('Thêm câu hỏi', 'lvt-online-exam'); ?></button>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-2 align-items-end" id="loe-question-filters">
                    <div class="col-md-3">
                        <label class="form-label" for="loe-question-search"><?php echo esc_html__('Tìm kiếm', 'lvt-online-exam'); ?></label>
                        <input type="search" class="form-control" id="loe-question-search" placeholder="<?php echo esc_attr__('Nội dung câu hỏi…', 'lvt-online-exam'); ?>" />
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="loe-question-type-filter"><?php echo esc_html__('Loại', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-question-type-filter">
                            <option value=""><?php echo esc_html__('Tất cả', 'lvt-online-exam'); ?></option>
                            <option value="multiple"><?php echo esc_html__('Trắc nghiệm 1 đáp án', 'lvt-online-exam'); ?></option>
                            <option value="multi"><?php echo esc_html__('Nhiều đáp án', 'lvt-online-exam'); ?></option>
                            <option value="true_false"><?php echo esc_html__('Đúng / Sai', 'lvt-online-exam'); ?></option>
                            <option value="fill"><?php echo esc_html__('Điền khuyết', 'lvt-online-exam'); ?></option>
                            <option value="essay"><?php echo esc_html__('Tự luận', 'lvt-online-exam'); ?></option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="loe-question-subject-filter"><?php echo esc_html__('Môn', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-question-subject-filter">
                            <option value=""><?php echo esc_html__('Tất cả môn', 'lvt-online-exam'); ?></option>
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
                <table class="table loe-grid mb-0 align-middle" id="loe-question-table">
                    <thead>
                        <tr>
                            <th class="loe-grid-stt" scope="col"><?php echo esc_html__('STT', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="stem" scope="col"><?php echo esc_html__('Câu hỏi', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="type" scope="col"><?php echo esc_html__('Loại', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="subject" scope="col"><?php echo esc_html__('Môn', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="score" scope="col"><?php echo esc_html__('Điểm', 'lvt-online-exam'); ?></th>
                            <th class="loe-sortable" data-sort="options" scope="col"><?php echo esc_html__('Options', 'lvt-online-exam'); ?></th>
                            <th class="text-end loe-grid-actions" scope="col"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="loe-question-rows">
                        <tr><td colspan="7" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="small text-muted" id="loe-question-meta"></span>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-question-prev" disabled>&laquo;</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-question-next" disabled>&raquo;</button>
                </div>
            </div>
        </div>
        <div class="loe-list-toolbar loe-list-toolbar--bottom" aria-label="<?php echo esc_attr__('Thao tác danh sách', 'lvt-online-exam'); ?>"></div>
    </div>

    <div class="modal fade" id="loe-question-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form class="modal-content" id="loe-question-form">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="loe-question-modal-title"><?php echo esc_html__('Thêm câu hỏi', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="loe-question-id" value="" />
                    <div class="mb-3">
                        <label class="form-label" for="loe-question-stem"><?php echo esc_html__('Nội dung', 'lvt-online-exam'); ?></label>
                        <textarea class="form-control" id="loe-question-stem" rows="3" required></textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label" for="loe-question-type"><?php echo esc_html__('Loại', 'lvt-online-exam'); ?></label>
                            <select class="form-select" id="loe-question-type" required>
                                <option value="multiple"><?php echo esc_html__('Trắc nghiệm 1 đáp án', 'lvt-online-exam'); ?></option>
                                <option value="multi"><?php echo esc_html__('Nhiều đáp án', 'lvt-online-exam'); ?></option>
                                <option value="true_false"><?php echo esc_html__('Đúng / Sai', 'lvt-online-exam'); ?></option>
                                <option value="fill"><?php echo esc_html__('Điền khuyết', 'lvt-online-exam'); ?></option>
                                <option value="essay"><?php echo esc_html__('Tự luận', 'lvt-online-exam'); ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="loe-question-subject"><?php echo esc_html__('Môn', 'lvt-online-exam'); ?></label>
                            <select class="form-select" id="loe-question-subject">
                                <option value=""><?php echo esc_html__('— Không —', 'lvt-online-exam'); ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="loe-question-topic"><?php echo esc_html__('Chủ đề', 'lvt-online-exam'); ?></label>
                            <select class="form-select" id="loe-question-topic">
                                <option value=""><?php echo esc_html__('— Không —', 'lvt-online-exam'); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label" for="loe-question-score"><?php echo esc_html__('Điểm mặc định', 'lvt-online-exam'); ?></label>
                            <input type="number" step="0.01" min="0" class="form-control" id="loe-question-score" value="1" />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="loe-question-difficulty"><?php echo esc_html__('Độ khó', 'lvt-online-exam'); ?></label>
                            <input class="form-control" id="loe-question-difficulty" maxlength="20" placeholder="easy / medium / hard" />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="loe-question-status"><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></label>
                            <select class="form-select" id="loe-question-status">
                                <option value="active"><?php echo esc_html__('Đang hoạt động', 'lvt-online-exam'); ?></option>
                                <option value="archived"><?php echo esc_html__('Đã lưu trữ', 'lvt-online-exam'); ?></option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loe-question-explanation"><?php echo esc_html__('Giải thích (tuỳ chọn)', 'lvt-online-exam'); ?></label>
                        <textarea class="form-control" id="loe-question-explanation" rows="2"></textarea>
                    </div>
                    <div class="mb-3 d-none" id="loe-fill-settings">
                        <label class="form-label" for="loe-fill-answers"><?php echo esc_html__('Đáp án chấp nhận (mỗi dòng một đáp án)', 'lvt-online-exam'); ?></label>
                        <textarea class="form-control" id="loe-fill-answers" rows="3"></textarea>
                    </div>
                    <div id="loe-options-panel">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0"><?php echo esc_html__('Đáp án / lựa chọn', 'lvt-online-exam'); ?></label>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="loe-option-add"><?php echo esc_html__('Thêm lựa chọn', 'lvt-online-exam'); ?></button>
                        </div>
                        <div id="loe-options-list"></div>
                        <div class="form-text"><?php echo esc_html__('Đánh dấu đáp án đúng. Trắc nghiệm 1 đáp án chỉ chọn một.', 'lvt-online-exam'); ?></div>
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
