<?php
/**
 * Foundation admin placeholder.
 *
 * @var array<string, mixed> $me
 * @var array<string, bool> $tables
 * @var int $okCount
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin">
    <div class="container-fluid py-3">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1"><?php echo esc_html__('Tổng quan', 'lvt-online-exam'); ?></h1>
                <p class="text-muted mb-0">
                    <?php
                    $roleLabel = isset($me['account_role_label']) ? (string) $me['account_role_label'] : __('Tài khoản', 'lvt-online-exam');
                    echo esc_html(sprintf(
                        /* translators: %s: account role label */
                        __('Bảng điều khiển %s — các module theo quyền của bạn.', 'lvt-online-exam'),
                        $roleLabel
                    ));
                    ?>
                </p>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <?php if (!empty($me['account_role_label'])) : ?>
                    <span class="badge text-bg-primary"><?php echo esc_html((string) $me['account_role_label']); ?></span>
                <?php endif; ?>
                <span class="badge text-bg-success"><?php echo esc_html(LOE_VERSION); ?></span>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small"><?php echo esc_html__('Phiên bản DB', 'lvt-online-exam'); ?></div>
                        <div class="fs-4 fw-semibold"><?php echo esc_html((string) get_option('loe_db_version', 0)); ?> / <?php echo esc_html((string) LOE_DB_VERSION); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small"><?php echo esc_html__('Bảng dữ liệu', 'lvt-online-exam'); ?></div>
                        <div class="fs-4 fw-semibold"><?php echo esc_html($okCount . '/' . count($tables)); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small"><?php echo esc_html__('Mã tài khoản', 'lvt-online-exam'); ?></div>
                        <div class="fs-4 fw-semibold"><?php echo esc_html(isset($me['account_id']) ? (string) $me['account_id'] : (isset($me['teacher_id']) ? (string) $me['teacher_id'] : '—')); ?></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="text-muted small"><?php echo esc_html__('Vai trò', 'lvt-online-exam'); ?></div>
                        <div class="fs-6 fw-semibold"><?php
                            if (!empty($me['is_super_admin'])) {
                                echo esc_html__('Super Admin', 'lvt-online-exam');
                            } elseif (!empty($me['account_role_label'])) {
                                echo esc_html((string) $me['account_role_label']);
                            } else {
                                echo esc_html__('Tài khoản', 'lvt-online-exam');
                            }
                        ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header"><?php echo esc_html__('Phiên làm việc', 'lvt-online-exam'); ?></div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-2"><?php echo esc_html__('Người dùng', 'lvt-online-exam'); ?></dt>
                            <dd class="col-sm-10"><?php echo esc_html((string) ($me['display_name'] ?? '')); ?> (<?php echo esc_html((string) ($me['email'] ?? '')); ?>)</dd>
                            <dt class="col-sm-2"><?php echo esc_html__('Quyền', 'lvt-online-exam'); ?></dt>
                            <dd class="col-sm-10">
                                <?php foreach (($me['capabilities'] ?? array()) as $cap) : ?>
                                    <span class="badge text-bg-light border me-1 mb-1"><?php echo esc_html((string) $cap); ?></span>
                                <?php endforeach; ?>
                            </dd>
                            <dt class="col-sm-2"><?php echo esc_html__('REST health', 'lvt-online-exam'); ?></dt>
                            <dd class="col-sm-10"><code class="user-select-all"><?php echo esc_html(rest_url('loe/v1/health')); ?></code></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info mb-0">
            <?php
            $accountRole = (string) ($me['account_role'] ?? 'teacher');
            $classesLabel = $accountRole === 'parent'
                ? __('Nhóm học', 'lvt-online-exam')
                : ($accountRole === 'tutor' ? __('Nhóm / Lớp', 'lvt-online-exam') : __('Lớp học', 'lvt-online-exam'));
            $studentsLabel = $accountRole === 'parent'
                ? __('Hồ sơ con', 'lvt-online-exam')
                : __('Học sinh', 'lvt-online-exam');
            echo esc_html__('Modules đã mở:', 'lvt-online-exam');
            echo ' ';
            printf(
                '<a href="%s">%s</a> · <a href="%s">%s</a> · <a href="%s">%s</a> · <a href="%s">%s</a> · <a href="%s">%s</a>',
                esc_url(admin_url('admin.php?page=lvt-online-exam-classes')),
                esc_html($classesLabel),
                esc_url(admin_url('admin.php?page=lvt-online-exam-students')),
                esc_html($studentsLabel),
                esc_url(admin_url('admin.php?page=lvt-online-exam-subjects')),
                esc_html__('Môn học', 'lvt-online-exam'),
                esc_url(admin_url('admin.php?page=lvt-online-exam-questions')),
                esc_html__('Câu hỏi', 'lvt-online-exam'),
                esc_url(admin_url('admin.php?page=lvt-online-exam-exams')),
                esc_html__('Đề thi', 'lvt-online-exam')
            );
            ?>
        </div>
    </div>
</div>
