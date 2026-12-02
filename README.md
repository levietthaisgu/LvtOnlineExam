# LvtOnlineExam

Plugin WordPress **`lvt-online-exam`** — Foundation → … → Attempts → **Grading** (chấm tự luận).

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
| Plugin admin | WP Admin → **LVT Online Exam** → … / Exams / **Chấm bài** |
| Student exam | `/loe/exam/{slug}` |
| REST | `/attempts/{id}`, `POST /attempts/{id}/grade-essay`, `/exams/{id}/results` |

```bash
bash scripts/smoke.sh
```

## Plugin

`plugins/lvt-online-exam/` — đã có Classes → Grading; tiếp theo Analytics / ImportExport.
