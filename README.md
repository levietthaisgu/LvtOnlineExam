# LvtOnlineExam

Demo WordPress chạy cục bộ: một giao diện thi trực tuyến, ba đề mẫu, và MariaDB.

## Chạy

```bash
bash scripts/cloud-install.sh
bash scripts/cloud-start.sh
```

Mở [http://127.0.0.1:8080](http://127.0.0.1:8080).

| Việc | Giá trị |
| --- | --- |
| Trang chủ | http://127.0.0.1:8080 |
| Quản trị | http://127.0.0.1:8080/wp-admin |
| Tài khoản | `demo` / `demo-lvt-2026` |

Tài khoản và mật khẩu cơ sở dữ liệu trong `compose.yaml` chỉ dùng cho bản demo trên máy này.

Kiểm tra nhanh sau khi trang đã lên:

```bash
bash scripts/smoke.sh
```

## Bên trong

- `compose.yaml` — WordPress 7.1.5, WP-CLI và MariaDB 11.4
- `theme/lvt-exam` — giao diện và bài làm mẫu
- `scripts/seed.php` — ba đề thi được nạp lại mỗi lần khởi động
