# LvtOnlineExam

Demo WordPress cục bộ giữ cấu trúc gốc: theme mặc định, bài viết (`post`), plugin, `wp-admin`.

## Chạy

```bash
bash scripts/cloud-install.sh
bash scripts/cloud-start.sh
```

Trên Cloud Agent: bấm biểu tượng phích cắm (Forwarded Ports), chuyển tiếp cổng `8080`, rồi mở `http://localhost:8080`.

| Việc | Giá trị |
| --- | --- |
| Trang chủ | http://localhost:8080 |
| Quản trị | http://localhost:8080/wp-admin |
| Tài khoản | `demo` / `demo-lvt-2026` |

## Cấu trúc

| Thành phần | Vai trò |
| --- | --- |
| Theme `twentytwentyfive` | Giao diện đi kèm WordPress |
| Bài viết (`post`) | Ba đề mẫu trên trang chủ dạng blog |
| Plugin `plugins/lvt-exam` | Form trắc nghiệm gắn vào nội dung bài viết |
| `compose.yaml` | WordPress 7.1.5 + MariaDB 11.4 |

Kiểm tra nhanh:

```bash
bash scripts/smoke.sh
```
