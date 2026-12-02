# LvtOnlineExam

Plugin WordPress **`lvt-online-exam`** — Foundation → … → Exams → **Attempts** (HS làm bài).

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
| Admin | `/wp-admin` · `demo` / `demo-lvt-2026` |
| Plugin admin | WP Admin → **LVT Online Exam** → … / Exams |
| Student exam | `/loe/exam/{slug}` |
| REST | `/public/exams/{slug}/start`, `/attempts/current`, `/attempts/submit` |

```bash
bash scripts/smoke.sh
```

## Plugin

`plugins/lvt-online-exam/` — đã có Classes → Attempts; tiếp theo Grading essay / Analytics.
