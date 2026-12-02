# Phase 1 — Teacher Connections

## Quyết định

- Module `src/Modules/Connections/` + REST `/loe/v1/teacher/connections*`.
- DB v4: `loe_teacher_connection_requests`, `loe_teacher_connections` (pair chuẩn hóa min/max id).
- Notification tối giản: `loe_notifications` (badge + list nhẹ).
- Teacher menu: **Kết nối giáo viên** → `lvt-online-exam-connections`.
- Cap: tái sử dụng `loe_access_dashboard` (chỉ teacher active).
- Không lộ email/phone trên discover/public card.
