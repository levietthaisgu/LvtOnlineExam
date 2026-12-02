<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap loe-admin" data-loe-page="sa-landing">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
            <h1 class="h3 mb-1"><?php echo esc_html__('Quản lý Landing Page', 'lvt-online-exam'); ?></h1>
            <p class="text-muted mb-0"><?php echo esc_html__('Chỉnh sửa nội dung, bật/tắt section, sắp xếp và xuất bản.', 'lvt-online-exam'); ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary btn-sm" id="loe-lp-preview" href="#" target="_blank" rel="noopener"><?php echo esc_html__('Xem trước Draft', 'lvt-online-exam'); ?></a>
            <a class="btn btn-outline-secondary btn-sm" id="loe-lp-public" href="#" target="_blank" rel="noopener"><?php echo esc_html__('Trang công khai', 'lvt-online-exam'); ?></a>
            <button type="button" class="btn btn-outline-warning btn-sm" id="loe-lp-reset"><?php echo esc_html__('Khôi phục mặc định', 'lvt-online-exam'); ?></button>
            <button type="button" class="btn btn-outline-primary btn-sm" id="loe-lp-save"><?php echo esc_html__('Lưu nháp', 'lvt-online-exam'); ?></button>
            <button type="button" class="btn btn-primary btn-sm" id="loe-lp-publish"><?php echo esc_html__('Xuất bản', 'lvt-online-exam'); ?></button>
        </div>
    </div>

    <div id="loe-lp-alert" class="alert d-none" role="alert"></div>
    <p class="small text-muted" id="loe-lp-meta"></p>

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#loe-lp-tab-sections" type="button"><?php echo esc_html__('Sections', 'lvt-online-exam'); ?></button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#loe-lp-tab-general" type="button"><?php echo esc_html__('Cài đặt chung', 'lvt-online-exam'); ?></button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="loe-lp-tab-sections">
            <div class="table-responsive">
                <table class="table align-middle bg-white">
                    <thead>
                        <tr>
                            <th style="width:3rem"></th>
                            <th><?php echo esc_html__('Section', 'lvt-online-exam'); ?></th>
                            <th><?php echo esc_html__('Trạng thái', 'lvt-online-exam'); ?></th>
                            <th class="text-end"><?php echo esc_html__('Thao tác', 'lvt-online-exam'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="loe-lp-section-rows">
                        <tr><td colspan="4" class="text-muted"><?php echo esc_html__('Đang tải…', 'lvt-online-exam'); ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="loe-lp-tab-general">
            <form id="loe-lp-general-form" class="row g-3 bg-white p-3 border rounded">
                <div class="col-md-6">
                    <label class="form-label"><?php echo esc_html__('Tên hệ thống', 'lvt-online-exam'); ?></label>
                    <input type="text" class="form-control" name="site_name" />
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?php echo esc_html__('Mô tả ngắn', 'lvt-online-exam'); ?></label>
                    <input type="text" class="form-control" name="tagline" />
                </div>
                <div class="col-md-4">
                    <label class="form-label"><?php echo esc_html__('Email', 'lvt-online-exam'); ?></label>
                    <input type="email" class="form-control" name="contact_email" />
                </div>
                <div class="col-md-4">
                    <label class="form-label"><?php echo esc_html__('Điện thoại', 'lvt-online-exam'); ?></label>
                    <input type="text" class="form-control" name="contact_phone" />
                </div>
                <div class="col-md-4">
                    <label class="form-label"><?php echo esc_html__('Địa chỉ', 'lvt-online-exam'); ?></label>
                    <input type="text" class="form-control" name="contact_address" />
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?php echo esc_html__('SEO title', 'lvt-online-exam'); ?></label>
                    <input type="text" class="form-control" name="seo_title" />
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?php echo esc_html__('SEO description', 'lvt-online-exam'); ?></label>
                    <input type="text" class="form-control" name="seo_description" />
                </div>
                <div class="col-md-3">
                    <label class="form-label"><?php echo esc_html__('Primary color', 'lvt-online-exam'); ?></label>
                    <input type="color" class="form-control form-control-color w-100" name="primary_color" />
                </div>
                <div class="col-md-3">
                    <label class="form-label"><?php echo esc_html__('Secondary color', 'lvt-online-exam'); ?></label>
                    <input type="color" class="form-control form-control-color w-100" name="secondary_color" />
                </div>
                <div class="col-md-3">
                    <label class="form-label"><?php echo esc_html__('Font', 'lvt-online-exam'); ?></label>
                    <select class="form-select" name="font_family">
                        <option value="Manrope">Manrope</option>
                        <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
                        <option value="Source Sans 3">Source Sans 3</option>
                        <option value="IBM Plex Sans">IBM Plex Sans</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label"><?php echo esc_html__('Chiều rộng màn hình', 'lvt-online-exam'); ?></label>
                    <select class="form-select" name="container_width">
                        <option value="960px"><?php echo esc_html__('960px — Gọn', 'lvt-online-exam'); ?></option>
                        <option value="1120px"><?php echo esc_html__('1120px — Vừa', 'lvt-online-exam'); ?></option>
                        <option value="1280px"><?php echo esc_html__('1280px — Rộng', 'lvt-online-exam'); ?></option>
                        <option value="1440px"><?php echo esc_html__('1440px — Rất rộng', 'lvt-online-exam'); ?></option>
                        <option value="100%"><?php echo esc_html__('100% — Full màn hình', 'lvt-online-exam'); ?></option>
                    </select>
                    <div class="form-text"><?php echo esc_html__('Độ rộng tối đa vùng nội dung trang chủ.', 'lvt-online-exam'); ?></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label"><?php echo esc_html__('Header BG', 'lvt-online-exam'); ?></label>
                    <input type="color" class="form-control form-control-color w-100" name="header_bg" />
                </div>
                <div class="col-md-3">
                    <label class="form-label"><?php echo esc_html__('Footer BG', 'lvt-online-exam'); ?></label>
                    <input type="color" class="form-control form-control-color w-100" name="footer_bg" />
                </div>
                <div class="col-md-3">
                    <label class="form-label"><?php echo esc_html__('Login URL', 'lvt-online-exam'); ?></label>
                    <input type="url" class="form-control" name="login_url" />
                </div>
                <div class="col-md-3">
                    <label class="form-label"><?php echo esc_html__('Register URL', 'lvt-online-exam'); ?></label>
                    <input type="url" class="form-control" name="register_url" />
                </div>
                <div class="col-md-4">
                    <label class="form-label"><?php echo esc_html__('Logo (attachment ID)', 'lvt-online-exam'); ?></label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="logo_id" min="0" />
                        <button type="button" class="btn btn-outline-secondary" data-loe-media="logo_id"><?php echo esc_html__('Chọn', 'lvt-online-exam'); ?></button>
                    </div>
                    <img class="img-thumbnail mt-2 d-none" data-loe-media-preview="logo_id" alt="" style="max-height:64px" />
                </div>
                <div class="col-md-4">
                    <label class="form-label"><?php echo esc_html__('Favicon ID', 'lvt-online-exam'); ?></label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="favicon_id" min="0" />
                        <button type="button" class="btn btn-outline-secondary" data-loe-media="favicon_id"><?php echo esc_html__('Chọn', 'lvt-online-exam'); ?></button>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><?php echo esc_html__('OG image ID', 'lvt-online-exam'); ?></label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="og_image_id" min="0" />
                        <button type="button" class="btn btn-outline-secondary" data-loe-media="og_image_id"><?php echo esc_html__('Chọn', 'lvt-online-exam'); ?></button>
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="replace_front_page" id="loe-lp-replace-front" value="1" />
                        <label class="form-check-label" for="loe-lp-replace-front"><?php echo esc_html__('Hiển thị Landing Page trên trang chủ WordPress', 'lvt-online-exam'); ?></label>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="loe-lp-editor-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="loe-lp-editor-title"><?php echo esc_html__('Chỉnh sửa section', 'lvt-online-exam'); ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="loe-lp-editor-body"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo esc_html__('Hủy', 'lvt-online-exam'); ?></button>
                    <button type="button" class="btn btn-primary" id="loe-lp-editor-save"><?php echo esc_html__('Lưu section', 'lvt-online-exam'); ?></button>
                </div>
            </div>
        </div>
    </div>
</div>
