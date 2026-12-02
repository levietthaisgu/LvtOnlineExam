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

## Ngôn ngữ UI Teacher

- Giữ tên menu cha **LVT Online Exam**.
- Submenu + title/H1 màn hình dùng tiếng Việt (Tổng quan, Lớp học, Học sinh, …).

## Kiến trúc nhanh

- Plugin: `plugins/lvt-online-exam/`
- Không Composer; autoload `LVT\OnlineExam\`
- REST: `/wp-json/loe/v1/...`
- Admin assets: `assets/admin/js/admin.js`, `assets/admin/css/admin.css`
