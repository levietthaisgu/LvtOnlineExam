<?php
/**
 * Public student exam UI.
 *
 * @var string $slug from query var when included via ExamRoutes
 */

if (!defined('ABSPATH')) {
    exit;
}

$slug = isset($slug) && is_string($slug) ? $slug : (string) get_query_var('loe_exam_slug');
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?php echo esc_html__('Làm bài thi', 'lvt-online-exam'); ?> · LVT Online Exam</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="<?php echo esc_url(LOE_PLUGIN_URL . 'assets/public/css/exam.css?ver=' . rawurlencode(LOE_VERSION)); ?>" />
</head>
<body class="loe-public-exam">
<main class="container py-4" id="loe-exam-app" data-slug="<?php echo esc_attr($slug); ?>" data-rest="<?php echo esc_url(rest_url('loe/v1')); ?>">
    <div class="loe-exam-shell mx-auto">
        <header class="mb-4">
            <p class="text-uppercase small text-muted mb-1">LVT Online Exam</p>
            <h1 class="h3 mb-0" id="loe-exam-title"><?php echo esc_html__('Đang tải đề…', 'lvt-online-exam'); ?></h1>
            <p class="text-muted mb-0" id="loe-exam-meta"></p>
        </header>

        <div id="loe-alert" class="alert d-none" role="alert"></div>

        <section id="loe-start-panel" class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 mb-3"><?php echo esc_html__('Thông tin thí sinh', 'lvt-online-exam'); ?></h2>
                <form id="loe-start-form" class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="loe-student-name"><?php echo esc_html__('Họ và tên', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-student-name" required maxlength="191" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="loe-student-code"><?php echo esc_html__('Mã học sinh', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-student-code" maxlength="64" />
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="loe-student-class"><?php echo esc_html__('Lớp', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-student-class" maxlength="191" />
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary"><?php echo esc_html__('Bắt đầu làm bài', 'lvt-online-exam'); ?></button>
                    </div>
                </form>
            </div>
        </section>

        <section id="loe-attempt-panel" class="d-none">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="small text-muted" id="loe-timer"></div>
                <button type="button" class="btn btn-success" id="loe-submit"><?php echo esc_html__('Nộp bài', 'lvt-online-exam'); ?></button>
            </div>
            <div id="loe-questions" class="vstack gap-3"></div>
        </section>

        <section id="loe-result-panel" class="card border-0 shadow-sm d-none">
            <div class="card-body p-4">
                <h2 class="h5"><?php echo esc_html__('Kết quả', 'lvt-online-exam'); ?></h2>
                <p class="display-6 mb-1" id="loe-result-score"></p>
                <p class="text-muted mb-0" id="loe-result-note"></p>
            </div>
        </section>
    </div>
</main>
<script src="<?php echo esc_url(LOE_PLUGIN_URL . 'assets/public/js/exam.js?ver=' . rawurlencode(LOE_VERSION)); ?>"></script>
</body>
</html>
