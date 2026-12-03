# AGENTS.md — LVT Online Exam

Hướng dẫn cho agent/developer khi sửa plugin `lvt-online-exam`.

## Quy tắc lưới danh sách (bắt buộc)

Mọi màn hình **danh sách dạng bảng** (Teacher + Super Admin) phải tuân thủ:

1. **Cột STT** — cột đầu tiên, số thứ tự theo trang hiện tại: `(page - 1) * per_page + index + 1`.
2. **Sắp xếp header** — các cột quan trọng (tên, mã, ngày, trạng thái, …) có header bấm được để sort (ít nhất client-side trên trang hiện tại; ưu tiên `orderby`/`order` API khi có).
3. **Màu nền header** — `thead` có nền phân biệt (dùng class `.loe-grid`).
4. **Zebra rows** — dòng chẵn/lẻ có nền nhẹ xen kẽ.
5. **Cột Thao tác** — luôn có nút **Copy** (nhân bản bản ghi) cùng Sửa/Xóa (hoặc tương đương).
6. **Toolbar trên + dưới** — nhóm nút chức năng phía trên danh sách (Thêm / hành động chính) phải được lặp lại **dưới** danh sách.
7. **Responsive mobile** — bọc `.table-responsive.loe-grid-wrap`; ô không xuống hàng (`white-space: nowrap`); cuộn ngang thay vì wrap cột.

Chi tiết + class CSS/JS: [`docs/ui/list-grid-conventions.md`](docs/ui/list-grid-conventions.md).

## Quy tắc nút Lọc (bắt buộc)

Nút submit lọc/tìm trên form danh sách:

1. **Width vừa nội dung** — không `w-100`; bọc `col-auto` (hoặc tương đương), nút `width: auto`.
2. **Màu xanh lá** — class `btn btn-success loe-btn-filter`.
3. **Icon kính lúp phía trước** — `<span class="dashicons dashicons-search" aria-hidden="true"></span>` rồi mới text `Lọc` / `Tìm`.

Ví dụ:

```html
<div class="col-auto">
  <button type="submit" class="btn btn-success loe-btn-filter">
    <span class="dashicons dashicons-search" aria-hidden="true"></span>
    <?php echo esc_html__('Lọc', 'lvt-online-exam'); ?>
  </button>
</div>
```

## Quy tắc màu badge trạng thái / loại (bắt buộc)

Mọi **trạng thái** và **loại** (loại câu hỏi, trạng thái môn/lớp/đề…) hiển thị bằng badge màu phân biệt — không dùng `text-bg-light` trung tính.

Helpers trong `assets/admin/js/admin.js`: `loeStatusBadge`, `loeTypeBadge`, `loeShareStatusBadge`, `loeBadge`.

| Nhóm | Giá trị | Tone Bootstrap |
|------|---------|----------------|
| Entity status | `active` | `success` |
| | `archived` / `inactive` / `draft` / `expired` | `secondary` |
| | `published` / `graded` / `approved` / `success` | `success` |
| | `pending` / `closed` / `partial` | `warning` |
| | `rejected` / `suspended` / `failed` | `danger` |
| | `hidden` | `dark` |
| | `in_progress` | `info` |
| | `submitted` | `primary` |
| Visibility | `public` | `info` |
| | `private` | `secondary` |
| Question type | `multiple` | `primary` |
| | `multi` | `info` |
| | `true_false` | `success` |
| | `fill` | `warning` |
| | `essay` | `danger` |

Khi thêm trạng thái/loại mới: map tone trong helper, không hard-code badge xám.

## Vai trò tài khoản (một role / user)

- WP roles: `loe_teacher`, `loe_tutor`, `loe_parent` — mỗi user đúng một role.
- `teacher_id` trên bảng nghiệp vụ = **owner user id** (tương thích ngược).
- Role chỉ đổi qua Super Admin duyệt `role_change_requests` — không tin role từ client.
- Chi tiết: [`docs/architecture/multi-role-accounts.md`](docs/architecture/multi-role-accounts.md).

## Ngôn ngữ UI Teacher

- Giữ tên menu cha **LVT Online Exam**.
- Submenu + title/H1 màn hình dùng tiếng Việt (Tổng quan, Lớp học, Học sinh, …).
- Label menu có thể khác theo role (vd. Phụ huynh: Hồ sơ con / Nhóm học).

## Kiến trúc nhanh

- Plugin: `plugins/lvt-online-exam/`
- Không Composer; autoload `LVT\OnlineExam\`
- REST: `/wp-json/loe/v1/...`
- Admin assets: `assets/admin/js/admin.js`, `assets/admin/css/admin.css`
