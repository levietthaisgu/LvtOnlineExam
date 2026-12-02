# LvtOnlineExam

Plugin WordPress **`lvt-online-exam`** — … → Landing Page CMS → **Teacher Connections**.

Thiết kế: [`docs/architecture/foundation.md`](docs/architecture/foundation.md) · Quy tắc agent: [`AGENTS.md`](AGENTS.md) · Lưới danh sách: [`docs/ui/list-grid-conventions.md`](docs/ui/list-grid-conventions.md)

## Quyết định đã chốt

1. Admin CSS: **Bootstrap 5**
2. **Không** dùng Composer/PSR-4 package — autoload thủ công trong plugin
3. Đã **bỏ** plugin demo `lvt-exam`

## Chạy môi trường

```bash
bash scripts/cloud-install.sh
bash scripts/cloud-start.sh
```

| Việc | Giá trị |
| --- | --- |
| Site | URL `trycloudflare.com` do start in ra (hoặc http://127.0.0.1:8080) |
| Admin (SA) | `/wp-admin` · `demo` / `demo-lvt-2026` |
| Teacher test | `teachera` / `TeacherA-2026` · `teacherb` / `TeacherB-2026` |
| Plugin admin | Teacher: **LVT Online Exam** · SA: **LVT Super Admin** (tách menu) |
| Landing Page | `/loe/` (có thể thay trang chủ) · SA: **Giao diện website** |
| Teacher | **Kết nối giáo viên** — discover / invite / accept |
| Student exam | `/loe/exam/{slug}` |
| REST | `/teacher/connections*`, `/landing`, `/sa/*`, … |

```bash
bash scripts/smoke.sh
```

## Plugin

`plugins/lvt-online-exam/` — đủ nghiệp vụ + Super Admin + Public Library + Landing Page CMS (CSV, không Composer).
Kiến trúc LP: [`docs/architecture/landing-page-phase1.md`](docs/architecture/landing-page-phase1.md)
