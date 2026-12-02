<?php
/**
 * Import / Export admin UI (CSV).
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="import-export">
    <div class="container-fluid py-3">
        <div class="mb-4">
            <h1 class="h3 mb-1"><?php echo esc_html__('Import / Export', 'lvt-online-exam'); ?></h1>
            <p class="text-muted mb-0"><?php echo esc_html__('Nhập học sinh & câu hỏi CSV; xuất kết quả đề thi. (CSV UTF-8, không cần Composer.)', 'lvt-online-exam'); ?></p>
        </div>

        <div id="loe-alert" class="alert d-none" role="alert"></div>

        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="loe-tab-students" data-bs-toggle="tab" data-bs-target="#loe-pane-students" type="button" role="tab"><?php echo esc_html__('Học sinh', 'lvt-online-exam'); ?></button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="loe-tab-questions" data-bs-toggle="tab" data-bs-target="#loe-pane-questions" type="button" role="tab"><?php echo esc_html__('Câu hỏi', 'lvt-online-exam'); ?></button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="loe-tab-export" data-bs-toggle="tab" data-bs-target="#loe-pane-export" type="button" role="tab"><?php echo esc_html__('Xuất kết quả', 'lvt-online-exam'); ?></button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="loe-tab-logs" data-bs-toggle="tab" data-bs-target="#loe-pane-logs" type="button" role="tab"><?php echo esc_html__('Nhật ký', 'lvt-online-exam'); ?></button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="loe-pane-students" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <p class="mb-3"><?php echo esc_html__('Cột: full_name, student_code, email, phone, class_code. Trùng mã HS sẽ được cập nhật.', 'lvt-online-exam'); ?></p>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="btn btn-outline-secondary" id="loe-dl-students-tpl"><?php echo esc_html__('Tải mẫu CSV', 'lvt-online-exam'); ?></button>
                        </div>
                        <form id="loe-import-students-form" class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label" for="loe-students-file"><?php echo esc_html__('File CSV', 'lvt-online-exam'); ?></label>
                                <input type="file" class="form-control" id="loe-students-file" accept=".csv,text/csv" required />
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100"><?php echo esc_html__('Nhập học sinh', 'lvt-online-exam'); ?></button>
                            </div>
                        </form>
                        <pre class="loe-io-result mt-3 mb-0 d-none" id="loe-students-result"></pre>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="loe-pane-questions" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <p class="mb-3"><?php echo esc_html__('Cột: stem, type, default_score, option_a–d, correct (A/B/…), accepted_answers (fill, dùng |).', 'lvt-online-exam'); ?></p>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button type="button" class="btn btn-outline-secondary" id="loe-dl-questions-tpl"><?php echo esc_html__('Tải mẫu CSV', 'lvt-online-exam'); ?></button>
                        </div>
                        <form id="loe-import-questions-form" class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label" for="loe-questions-file"><?php echo esc_html__('File CSV', 'lvt-online-exam'); ?></label>
                                <input type="file" class="form-control" id="loe-questions-file" accept=".csv,text/csv" required />
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100"><?php echo esc_html__('Nhập câu hỏi', 'lvt-online-exam'); ?></button>
                            </div>
                        </form>
                        <pre class="loe-io-result mt-3 mb-0 d-none" id="loe-questions-result"></pre>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="loe-pane-export" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <form id="loe-export-form" class="row g-3 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label" for="loe-export-exam"><?php echo esc_html__('Đề thi', 'lvt-online-exam'); ?></label>
                                <select class="form-select" id="loe-export-exam" required>
                                    <option value=""><?php echo esc_html__('— Chọn đề —', 'lvt-online-exam'); ?></option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-success w-100"><?php echo esc_html__('Tải CSV kết quả', 'lvt-online-exam'); ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="loe-pane-logs" role="tabpanel">
                <div class="card">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th><?php echo esc_html__('Thời gian', 'lvt-online-exam'); ?></th>
                                    <th><?php echo esc_html__('Loại', 'lvt-online-exam'); ?></th>
                                    <th><?php echo esc_html__('File', 'lvt-online-exam'); ?></th>
                                    <th><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></th>
                                    <th><?php echo esc_html__('Tóm tắt', 'lvt-online-exam'); ?></th>
                                </tr>
                            </thead>
                            <tbody id="loe-import-logs">
                                <tr><td colspan="5" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
