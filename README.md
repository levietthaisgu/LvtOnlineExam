# LvtOnlineExam

Plugin WordPress **`lvt-online-exam`** — … → Import/Export → **Super Admin + Public Question Library**.

Thiết kế: [`docs/architecture/foundation.md`](docs/architecture/foundation.md)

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
| Student exam | `/loe/exam/{slug}` |
| REST | `/sa/*`, `/library/questions`, visibility, import/export |

```bash
bash scripts/smoke.sh
```

## Plugin

`plugins/lvt-online-exam/` — đủ nghiệp vụ + Super Admin + Public Library (CSV, không Composer).
