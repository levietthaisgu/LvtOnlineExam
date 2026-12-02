# LvtOnlineExam

Thiết kế Foundation plugin **lvt-online-exam**: xem [`docs/architecture/foundation.md`](docs/architecture/foundation.md).

Demo WordPress cục bộ (môi trường phát triển) giữ cấu trúc gốc: theme mặc định, bài viết (`post`), plugin demo `lvt-exam`, `wp-admin`.

## Chạy

```bash
bash scripts/cloud-install.sh
bash scripts/cloud-start.sh
```

`cloud-start.sh` tự mở một URL demo công khai qua Cloudflare Tunnel (không cần localhost trên máy bạn). URL được in ra khi start xong và lưu tại `/tmp/lvt-wordpress-demo.url`.

| Việc | Giá trị |
| --- | --- |
| Trang chủ demo | URL `https://….trycloudflare.com` do `cloud-start.sh` in ra |
| Quản trị | `<URL-demo>/wp-admin` |
| Tài khoản | `demo` / `demo-lvt-2026` |

Chỉ mở tunnel (khi WordPress đã chạy):

```bash
bash scripts/demo-tunnel.sh
```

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
