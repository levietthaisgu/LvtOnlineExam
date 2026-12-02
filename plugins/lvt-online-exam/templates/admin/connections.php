<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="connections">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1"><?php echo esc_html__('Kết nối giáo viên', 'lvt-online-exam'); ?></h1>
            <p class="text-muted mb-0"><?php echo esc_html__('Tìm kiếm và kết nối với các giáo viên trong cộng đồng.', 'lvt-online-exam'); ?></p>
        </div>
        <div class="d-flex gap-2">
            <div class="border rounded px-3 py-2 bg-white">
                <div class="small text-muted"><?php echo esc_html__('Đã kết nối', 'lvt-online-exam'); ?></div>
                <div class="fs-5 fw-semibold" id="loe-conn-stat-connected">0</div>
            </div>
            <div class="border rounded px-3 py-2 bg-white">
                <div class="small text-muted"><?php echo esc_html__('Lời mời chờ', 'lvt-online-exam'); ?></div>
                <div class="fs-5 fw-semibold" id="loe-conn-stat-pending">0</div>
            </div>
        </div>
    </div>

    <div id="loe-conn-alert" class="alert d-none" role="alert"></div>

    <ul class="nav nav-tabs mb-3" id="loe-conn-tabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#loe-conn-discover" type="button" data-tab="discover">
                <?php echo esc_html__('Khám phá', 'lvt-online-exam'); ?>
                <span class="loe-conn-tab-count" data-count-for="discover">(0)</span>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#loe-conn-connected" type="button" data-tab="connected">
                <?php echo esc_html__('Đã kết nối', 'lvt-online-exam'); ?>
                <span class="loe-conn-tab-count" data-count-for="connected">(0)</span>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#loe-conn-received" type="button" data-tab="received">
                <?php echo esc_html__('Lời mời nhận được', 'lvt-online-exam'); ?>
                <span class="loe-conn-tab-count" data-count-for="received">(0)</span>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#loe-conn-sent" type="button" data-tab="sent">
                <?php echo esc_html__('Đã gửi', 'lvt-online-exam'); ?>
                <span class="loe-conn-tab-count" data-count-for="sent">(0)</span>
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="loe-conn-discover">
            <form class="row g-2 mb-3" id="loe-conn-discover-form">
                <div class="col-md-6"><input type="search" class="form-control" id="loe-conn-discover-q" placeholder="<?php echo esc_attr__('Tìm theo tên hoặc username…', 'lvt-online-exam'); ?>" /></div>
                <div class="col-auto"><button class="btn btn-success loe-btn-filter" type="submit"><span class="dashicons dashicons-search" aria-hidden="true"></span> <?php echo esc_html__('Tìm', 'lvt-online-exam'); ?></button></div>
            </form>
            <div id="loe-conn-discover-grid" class="loe-conn-grid"></div>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="small text-muted" id="loe-conn-discover-meta"></div>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-conn-discover-prev" disabled><?php echo esc_html__('Trước', 'lvt-online-exam'); ?></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-conn-discover-next" disabled><?php echo esc_html__('Sau', 'lvt-online-exam'); ?></button>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="loe-conn-connected">
            <form class="row g-2 mb-3" id="loe-conn-connected-form">
                <div class="col-md-6"><input type="search" class="form-control" id="loe-conn-connected-q" placeholder="<?php echo esc_attr__('Tìm giáo viên đã kết nối…', 'lvt-online-exam'); ?>" /></div>
                <div class="col-auto"><button class="btn btn-success loe-btn-filter" type="submit"><span class="dashicons dashicons-search" aria-hidden="true"></span> <?php echo esc_html__('Tìm', 'lvt-online-exam'); ?></button></div>
            </form>
            <div id="loe-conn-connected-grid" class="loe-conn-grid"></div>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="small text-muted" id="loe-conn-connected-meta"></div>
                <div class="btn-group">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-conn-connected-prev" disabled><?php echo esc_html__('Trước', 'lvt-online-exam'); ?></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="loe-conn-connected-next" disabled><?php echo esc_html__('Sau', 'lvt-online-exam'); ?></button>
                </div>
            </div>
        </div>

        <div class="tab-pane fade" id="loe-conn-received">
            <div id="loe-conn-received-grid" class="loe-conn-grid"></div>
        </div>

        <div class="tab-pane fade" id="loe-conn-sent">
            <div id="loe-conn-sent-grid" class="loe-conn-grid"></div>
        </div>
    </div>

    <div class="modal fade" id="loe-conn-disconnect-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5"><?php echo esc_html__('Hủy kết nối', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-0"><?php echo esc_html__('Bạn chắc chắn muốn hủy kết nối với giáo viên này?', 'lvt-online-exam'); ?></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo esc_html__('Đóng', 'lvt-online-exam'); ?></button>
                    <button type="button" class="btn btn-danger" id="loe-conn-disconnect-confirm"><?php echo esc_html__('Hủy kết nối', 'lvt-online-exam'); ?></button>
                </div>
            </div>
        </div>
    </div>
</div>
