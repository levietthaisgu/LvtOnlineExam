<?php
/**
 * Subjects & Topics admin UI.
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="subjects">
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 mb-1"><?php echo esc_html__('Môn học', 'lvt-online-exam'); ?></h1>
                <p class="text-muted mb-0"><?php echo esc_html__('Quản lý môn học và chủ đề cho ngân hàng câu hỏi.', 'lvt-online-exam'); ?></p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-primary" id="loe-topic-new" disabled><?php echo esc_html__('Thêm chủ đề', 'lvt-online-exam'); ?></button>
                <button type="button" class="btn btn-primary" id="loe-subject-new"><?php echo esc_html__('Thêm môn', 'lvt-online-exam'); ?></button>
            </div>
        </div>

        <div id="loe-alert" class="alert d-none" role="alert"></div>

        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><?php echo esc_html__('Môn học', 'lvt-online-exam'); ?></span>
                        <form class="d-flex gap-2" id="loe-subject-filters">
                            <input type="search" class="form-control form-control-sm" id="loe-subject-search" placeholder="<?php echo esc_attr__('Tìm môn…', 'lvt-online-exam'); ?>" />
                            <button type="submit" class="btn btn-sm btn-success loe-btn-filter"><span class="dashicons dashicons-search" aria-hidden="true"></span> <?php echo esc_html__('Lọc', 'lvt-online-exam'); ?></button>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th><?php echo esc_html__('Tên', 'lvt-online-exam'); ?></th>
                                    <th><?php echo esc_html__('Mã', 'lvt-online-exam'); ?></th>
                                    <th><?php echo esc_html__('Chủ đề', 'lvt-online-exam'); ?></th>
                                    <th><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></th>
                                    <th class="text-end"></th>
                                </tr>
                            </thead>
                            <tbody id="loe-subject-rows">
                                <tr><td colspan="5" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer small text-muted" id="loe-subject-meta"></div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span id="loe-topic-heading"><?php echo esc_html__('Chủ đề — chọn một môn', 'lvt-online-exam'); ?></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th><?php echo esc_html__('Tên chủ đề', 'lvt-online-exam'); ?></th>
                                    <th><?php echo esc_html__('Cha', 'lvt-online-exam'); ?></th>
                                    <th class="text-end"></th>
                                </tr>
                            </thead>
                            <tbody id="loe-topic-rows">
                                <tr><td colspan="3" class="text-muted"><?php echo esc_html__('Chọn môn để xem chủ đề.', 'lvt-online-exam'); ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer small text-muted" id="loe-topic-meta"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="loe-subject-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="loe-subject-form">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="loe-subject-modal-title"><?php echo esc_html__('Thêm môn', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="loe-subject-id" value="" />
                    <div class="mb-3">
                        <label class="form-label" for="loe-subject-name"><?php echo esc_html__('Tên môn', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-subject-name" required maxlength="191" />
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loe-subject-code"><?php echo esc_html__('Mã môn', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-subject-code" maxlength="64" />
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="loe-subject-status"><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-subject-status">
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

    <div class="modal fade" id="loe-topic-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="loe-topic-form">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="loe-topic-modal-title"><?php echo esc_html__('Thêm chủ đề', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="loe-topic-id" value="" />
                    <div class="mb-3">
                        <label class="form-label" for="loe-topic-name"><?php echo esc_html__('Tên chủ đề', 'lvt-online-exam'); ?></label>
                        <input class="form-control" id="loe-topic-name" required maxlength="191" />
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="loe-topic-parent"><?php echo esc_html__('Chủ đề cha (tuỳ chọn)', 'lvt-online-exam'); ?></label>
                        <select class="form-select" id="loe-topic-parent">
                            <option value=""><?php echo esc_html__('— Không —', 'lvt-online-exam'); ?></option>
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
