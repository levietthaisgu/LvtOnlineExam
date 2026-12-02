# Phase 1 — Audit Super Admin & Public Library

## Hiện trạng (tái sử dụng)

- Mọi bảng nghiệp vụ đã có `teacher_id`; `OwnershipGuard` + `listForTeacher(..., $allTeachers)` đã tách Teacher / SA (`manage_options` / `loe_manage_all`).
- REST lấy danh tính từ session WP, không tin `teacher_id` từ client.
- Student attempt API đã ẩn `is_correct` trước khi nộp.
- `loe_activity_logs` tồn tại nhưng chưa ghi sự kiện SA/library.

## Gaps cần bổ sung

1. **Teacher account status** — chưa có suspended/archived; SA chưa quản lý danh sách giáo viên.
2. **Question sharing** — thiếu `visibility`, `moderation_status`, nguồn copy (`source_*`).
3. **Public Library** — chưa có API/UI duyệt / sao chép.
4. **SA UI** — chưa có dashboard/menu quản trị hệ thống riêng.
5. **Capability** — thiếu `loe_manage_teachers`, `loe_moderate_questions` (SA dùng `manage_options` tạm ổn nhưng nên tường minh).
6. **Settings** — chưa có cờ duyệt tay/tự động cho public questions.

## Quyết định triển khai

- Migration `LOE_DB_VERSION=2` qua `dbDelta` (thêm cột questions).
- Trạng thái GV: user meta `loe_account_status` (+ `loe_phone`).
- CSV Import/Export giữ nguyên; không PhpSpreadsheet.
- Không rewrite plugin; mở rộng module mới `SuperAdmin`, `Library`, `Activity`.
