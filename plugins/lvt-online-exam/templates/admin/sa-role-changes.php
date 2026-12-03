<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="sa-role-changes">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1"><?php echo esc_html__('Yêu cầu đổi vai trò', 'lvt-online-exam'); ?></h1>
            <p class="text-muted mb-0"><?php echo esc_html__('Người dùng không tự đổi role — chỉ Super Admin phê duyệt.', 'lvt-online-exam'); ?></p>
        </div>
        <form id="loe-role-change-filter" class="d-flex gap-2">
            <select class="form-select form-select-sm" id="loe-role-change-status" style="width:auto">
                <option value="pending" selected><?php echo esc_html__('Chờ duyệt', 'lvt-online-exam'); ?></option>
                <option value="approved"><?php echo esc_html__('Đã duyệt', 'lvt-online-exam'); ?></option>
                <option value="rejected"><?php echo esc_html__('Từ chối', 'lvt-online-exam'); ?></option>
                <option value=""><?php echo esc_html__('Tất cả', 'lvt-online-exam'); ?></option>
            </select>
            <button type="submit" class="btn btn-sm btn-success loe-btn-filter"><span class="dashicons dashicons-search" aria-hidden="true"></span> <?php echo esc_html__('Lọc', 'lvt-online-exam'); ?></button>
        </form>
    </div>
    <div id="loe-alert" class="alert d-none" role="alert"></div>
    <div class="table-responsive bg-white border rounded">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?php echo esc_html__('Người dùng', 'lvt-online-exam'); ?></th>
                    <th><?php echo esc_html__('Từ', 'lvt-online-exam'); ?></th>
                    <th><?php echo esc_html__('Sang', 'lvt-online-exam'); ?></th>
                    <th><?php echo esc_html__('Lý do', 'lvt-online-exam'); ?></th>
                    <th><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></th>
                    <th><?php echo esc_html__('Thời gian', 'lvt-online-exam'); ?></th>
                    <th class="text-end"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th>
                </tr>
            </thead>
            <tbody id="loe-role-change-rows">
                <tr><td colspan="8" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr>
            </tbody>
        </table>
    </div>
</div>
