# Quy ước lưới danh sách (List Grid)

Áp dụng cho mọi bảng danh sách trong Teacher Dashboard và Super Admin.

## Markup chuẩn

```html
<div class="loe-list-toolbar loe-list-toolbar--top">…nút Thêm / hành động…</div>

<div class="card">
  <div class="table-responsive loe-grid-wrap">
    <table class="table loe-grid mb-0 align-middle">
      <thead>
        <tr>
          <th class="loe-grid-stt" scope="col">STT</th>
          <th class="loe-sortable" data-sort="name" scope="col">Tên</th>
          <!-- … -->
          <th class="text-end loe-grid-actions" scope="col">Thao tác</th>
        </tr>
      </thead>
      <tbody>…</tbody>
    </table>
  </div>
  <div class="card-footer">…phân trang…</div>
</div>

<div class="loe-list-toolbar loe-list-toolbar--bottom mt-3">…cùng nút như trên…</div>
```

## CSS

Dùng class có sẵn trong `assets/admin/css/admin.css`:

- `.loe-grid` — header nền, zebra, nowrap
- `.loe-grid-wrap` — cuộn ngang mobile
- `.loe-sortable` — cursor + mũi tên sort
- `.loe-list-toolbar` — hàng nút trên/dưới

## JS helpers (`admin.js`)

- `loeStt(page, perPage, index)`
- `loeActionBtns()` — HTML nút Copy / Sửa / Xóa (`loe-copy`, `loe-edit`, `loe-del`)
- `loeInitSortable(table)` — sort client theo `data-sort` / `data-sort-value`
- `loeMirrorToolbar(root)` — clone `.loe-list-toolbar--top` → `--bottom`

Khi render row: gắn `data-sort-value` trên `<td>` cho cột sortable nếu text hiển thị khác giá trị sort.

## Copy (nhân bản)

1. `GET` bản ghi theo id  
2. `POST` tạo mới với payload đã bỏ `id`; tên/mã thêm hậu tố ` (copy)` hoặc mã mới duy nhất  
3. Reload danh sách  

Không copy quan hệ nặng (lượt thi, kết quả) trừ khi module quy định rõ.

## Nút Lọc / Tìm

- Class: `btn btn-success loe-btn-filter`
- Không kéo full width (`w-100` cấm)
- Icon: `dashicons-search` trước label
- Cột bọc: `col-auto`

## Badge trạng thái / loại

Không dùng `badge text-bg-light` cho trạng thái hoặc loại câu hỏi. Dùng helpers:

- `loeStatusBadge(status, label?)`
- `loeTypeBadge(type, label?)`
- `loeShareStatusBadge(visibility, moderation)` — badge riêng cho chia sẻ + kiểm duyệt
- `loeBadge(label, tone)` — fallback khi cần tone tùy chỉnh

Bảng màu: xem `AGENTS.md` → “Quy tắc màu badge trạng thái / loại”.
