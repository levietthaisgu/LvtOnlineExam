<?php
/**
 * Analytics admin UI.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="analytics">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1"><?php echo esc_html__('Thống kê', 'lvt-online-exam'); ?></h1>
                <p class="text-muted mb-0"><?php echo esc_html__('Phân bố điểm và độ khó câu hỏi theo đề thi.', 'lvt-online-exam'); ?></p>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <form class="row g-2 align-items-end" id="loe-analytics-filters">
                    <div class="col-md-6">
                        <label class="form-label" for="loe-analytics-exam"><?php echo esc_html__('Đề thi', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-analytics-exam" required>
                            <option value=""><?php echo esc_html__('— Chọn đề —', 'lvt-online-exam'); ?></option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100"><?php echo esc_html__('Xem', 'lvt-online-exam'); ?></button>
                    </div>
                </form>
            </div>
        </div>

        <div id="loe-alert" class="alert d-none" role="alert"></div>

        <div id="loe-analytics-empty" class="text-muted"><?php echo esc_html__('Chọn đề thi để xem thống kê.', 'lvt-online-exam'); ?></div>

        <div id="loe-analytics-body" class="d-none">
            <div class="row g-3 mb-3" id="loe-analytics-kpis"></div>

            <div class="row g-3 mb-3">
                <div class="col-lg-5">
                    <div class="card h-100">
                        <div class="card-header"><?php echo esc_html__('Trạng thái bài làm', 'lvt-online-exam'); ?></div>
                        <div class="card-body" id="loe-analytics-status"></div>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="card h-100">
                        <div class="card-header"><?php echo esc_html__('Phân bố điểm (%)', 'lvt-online-exam'); ?></div>
                        <div class="card-body" id="loe-analytics-buckets"></div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><?php echo esc_html__('Theo câu hỏi', 'lvt-online-exam'); ?></div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th><?php echo esc_html__('Câu hỏi', 'lvt-online-exam'); ?></th>
                                <th><?php echo esc_html__('Loại', 'lvt-online-exam'); ?></th>
                                <th><?php echo esc_html__('Lượt', 'lvt-online-exam'); ?></th>
                                <th><?php echo esc_html__('Đúng', 'lvt-online-exam'); ?></th>
                                <th><?php echo esc_html__('Tỉ lệ đúng', 'lvt-online-exam'); ?></th>
                                <th><?php echo esc_html__('Điểm TB', 'lvt-online-exam'); ?></th>
                            </tr>
                        </thead>
                        <tbody id="loe-analytics-questions">
                            <tr><td colspan="6" class="text-muted"><?php echo esc_html__('—', 'lvt-online-exam'); ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
