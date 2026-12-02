# LVT Online Exam — Foundation Design

**Phạm vi giai đoạn này:** phân tích + thiết kế Foundation, Database Schema, Plugin Architecture, Authentication & Permissions.  
**Không triển khai** các module nghiệp vụ (Classes, Questions, Exams, Attempts, Grading, Analytics, ImportExport) cho đến khi Foundation hoàn thành và được duyệt.

Plugin đích: `lvt-online-exam`  
Công nghệ: WordPress, PHP 8.2+, MySQL, REST API, CSS/JS (Bootstrap hoặc Tailwind ở giai đoạn UI), PhpSpreadsheet (giai đoạn ImportExport).

---

## 1. Hiện trạng dự án

| Thành phần | Vai trò hiện tại | Ảnh hưởng tới plugin mới |
| --- | --- | --- |
| `compose.yaml` + `scripts/*` | Chạy WordPress 7.1.5 + MariaDB cục bộ / tunnel demo | Giữ làm môi trường phát triển; không đổi phạm vi |
| `plugins/lvt-exam/` (đã gỡ) | Plugin demo gắn quiz vào `post` meta | Đã loại bỏ; sản phẩm đích là `plugins/lvt-online-exam/` |
| Theme mặc định | Twenty Twenty-Five | Plugin mới **không phụ thuộc theme** |

**Kết luận:** cần plugin mới, cấu trúc module hóa, custom tables — không mở rộng `lvt-exam`.

---

## 2. Thành phần cần tạo (Foundation)

| Thành phần | Mục đích |
| --- | --- |
| Bootstrap plugin | Header WordPress, constants, autoload, hooks kích hoạt |
| Core | Service container nhẹ, config, hooks registry, i18n |
| Database | Schema version, migrator, repository base, ownership helpers |
| Authentication | Teacher (WP user + capabilities), Guest Student (attempt token) |
| Permissions | Capability map, ownership guard, REST permission callbacks |
| REST skeleton | Namespace `loe/v1`, health, me, auth endpoints tối thiểu |
| Admin shell (skeleton) | Menu + trang placeholder “Foundation ready” — không CRUD nghiệp vụ |
| Uninstall | Xóa options/tables khi gỡ (có flag an toàn) |

---

## 3. Cấu trúc thư mục đề xuất

```text
plugins/lvt-online-exam/
├── lvt-online-exam.php          # Entry point
├── uninstall.php
├── readme.txt
├── src/
│   ├── Plugin.php               # Boot, register modules
│   ├── Autoloader.php           # Autoload thủ công (không Composer ở Foundation)
│   ├── Core/
│   │   ├── Container.php
│   │   ├── Config.php
│   │   ├── Hooks.php
│   │   └── Assets.php
│   ├── Database/
│   │   ├── Migrator.php
│   │   ├── Schema.php
│   │   ├── TableNames.php
│   │   ├── Connection.php       # $wpdb wrapper + prepared statements
│   │   └── Repositories/
│   │       └── AbstractRepository.php
│   ├── Auth/
│   │   ├── Roles.php
│   │   ├── TeacherAuth.php
│   │   ├── StudentSession.php   # attempt token, không dùng WP user
│   │   └── TokenService.php
│   ├── Permissions/
│   │   ├── Capabilities.php
│   │   ├── OwnershipGuard.php
│   │   └── Policy.php
│   ├── Rest/
│   │   ├── RestServiceProvider.php
│   │   ├── Controllers/
│   │   │   ├── HealthController.php
│   │   │   └── MeController.php
│   │   └── Middleware/
│   │       ├── RateLimiter.php
│   │       └── TeacherAuthMiddleware.php
│   ├── Admin/
│   │   ├── Menu.php
│   │   └── Controllers/
│   │       └── DashboardPlaceholderController.php
│   └── Modules/                 # Business modules — GIAI ĐOẠN SAU
│       ├── Classes/
│       ├── Students/
│       ├── Subjects/
│       ├── Questions/
│       ├── Exams/
│       ├── Attempts/
│       ├── Grading/
│       ├── Results/
│       ├── Analytics/
│       └── ImportExport/
├── migrations/
│   └── 001_foundation.php       # Tạo toàn bộ bảng + indexes
├── assets/
│   ├── admin/
│   │   ├── css/
│   │   └── js/
│   └── public/
│       ├── css/
│       └── js/
├── templates/
│   ├── admin/
│   └── public/                  # Student frontend — sau
└── languages/
```

**Nguyên tắc:**

- Business logic nằm trong `src/` (services/repositories), không trong template.
- Không hardcode `teacher_id`; lấy từ user đăng nhập / ownership context.
- Mỗi module nghiệp vụ đăng ký qua `Plugin::registerModule()` khi đến giai đoạn tương ứng.

---

## 4. Phân quyền (Authentication & Permissions)

### 4.1 Nhóm người dùng

| Nhóm | Định danh | Cách xác thực | Phạm vi dữ liệu |
| --- | --- | --- | --- |
| Super Admin | WP user có `manage_options` **hoặc** capability `loe_manage_all` | WordPress login + nonce / cookie REST | Toàn hệ thống |
| Teacher | WP user có role `loe_teacher` + `loe_*` caps | WordPress login + nonce / Application Password (tùy chọn) | Chỉ bản ghi `teacher_id = current_user_id` |
| Guest Student | Không có WP account | Public exam link + form thông tin + **attempt token** | Chỉ attempt của mình qua token |

### 4.2 Capabilities đề xuất (Foundation)

| Capability | Super Admin | Teacher |
| --- | --- | --- |
| `loe_manage_all` | ✓ | |
| `loe_access_dashboard` | ✓ | ✓ |
| `loe_manage_own_data` | ✓ | ✓ |

Các capability nghiệp vụ (`loe_manage_classes`, `loe_manage_questions`, …) **đăng ký schema trong Foundation** nhưng chỉ gán đầy đủ khi mở module tương ứng — tránh scope creep.

### 4.3 Ownership

- Mọi bảng nghiệp vụ có `teacher_id` (BIGINT, WP user ID) khi thuộc sở hữu giáo viên.
- `OwnershipGuard::assertOwned(string $table, int $id, int $teacherId): void`
- REST permission callback: `current_user_can('loe_access_dashboard')` + ownership trên resource.
- Super Admin vượt ownership khi có `loe_manage_all`.

### 4.4 Guest Student session

1. Học sinh mở `/loe/exam/{public_slug}` (rewrite — giai đoạn Exams).
2. Gửi thông tin cá nhân → tạo `loe_attempts` với `attempt_token` (random 32+ bytes, hashed at rest optional; lưu raw token chỉ một lần khi phát hành).
3. Mọi API học sinh: header `X-LOE-Attempt-Token` hoặc cookie HttpOnly `loe_attempt`.
4. Token hết hạn theo `exams.end_at` / `attempts.expires_at`; không cho sửa sau `submitted_at`.
5. Không lộ đáp án đúng trong payload trước khi nộp.

### 4.5 Bảo mật Foundation

- Prepared statements qua `$wpdb->prepare`.
- Validate/sanitize input; escape output.
- REST nonce cho teacher; attempt token cho student.
- Rate limit theo IP + token trên endpoint public.
- Không trả lời chấm điểm từ client; server là nguồn sự thật.

---

## 5. Database Schema

Prefix thực tế: `{wpdb->prefix}loe_` (ví dụ `wp_loe_subjects`).  
Charset: `utf8mb4_unicode_ci`.  
Mọi bảng: `id` BIGINT UNSIGNED PK AI, `created_at` / `updated_at` DATETIME.

### 5.1 Versioning

| Option key | Ý nghĩa |
| --- | --- |
| `loe_db_version` | Phiên bản schema hiện tại (int / semver string) |
| `loe_installed_at` | Lần kích hoạt đầu |

`Migrator` chạy theo file trong `migrations/`, idempotent.

### 5.2 Bảng Foundation + nghiệp vụ (tạo từ migration 001)

Tạo **đủ bảng** ngay trong Foundation để tránh migration phá vỡ sau này; **chưa** viết CRUD nghiệp vụ.

#### `loe_subjects`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| teacher_id | BIGINT | INDEX |
| name | VARCHAR(191) | |
| code | VARCHAR(64) NULL | UNIQUE(teacher_id, code) |
| status | VARCHAR(20) | `active`/`archived` |
| created_at, updated_at | DATETIME | |

#### `loe_topics`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| teacher_id | BIGINT | INDEX |
| subject_id | BIGINT | FK logical → subjects |
| name | VARCHAR(191) | |
| parent_id | BIGINT NULL | Chủ đề lồng nhau (tùy chọn) |
| created_at, updated_at | DATETIME | |

#### `loe_classes`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| teacher_id | BIGINT | INDEX |
| name | VARCHAR(191) | |
| code | VARCHAR(64) NULL | |
| academic_year | VARCHAR(32) NULL | |
| status | VARCHAR(20) | |
| created_at, updated_at | DATETIME | |

#### `loe_students`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| teacher_id | BIGINT | INDEX |
| student_code | VARCHAR(64) NULL | Mã HS trong hệ thống giáo viên |
| full_name | VARCHAR(191) | |
| email | VARCHAR(191) NULL | |
| phone | VARCHAR(32) NULL | |
| meta_json | LONGTEXT NULL | JSON mở rộng |
| created_at, updated_at | DATETIME | |

UNIQUE(teacher_id, student_code) khi code NOT NULL.

#### `loe_class_students`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| class_id | BIGINT | INDEX |
| student_id | BIGINT | INDEX |
| teacher_id | BIGINT | denormalized ownership |
| enrolled_at | DATETIME | |
| UNIQUE(class_id, student_id) | | |

#### `loe_questions`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| teacher_id | BIGINT | INDEX |
| subject_id | BIGINT NULL | |
| topic_id | BIGINT NULL | |
| type | VARCHAR(32) | `multiple`,`true_false`,`fill`,`multi`,`essay` |
| stem | LONGTEXT | Nội dung câu hỏi |
| explanation | LONGTEXT NULL | |
| default_score | DECIMAL(10,2) | |
| difficulty | VARCHAR(20) NULL | |
| status | VARCHAR(20) | |
| settings_json | LONGTEXT NULL | per-type settings |
| created_at, updated_at | DATETIME | |

INDEX(teacher_id, type), INDEX(teacher_id, subject_id).

#### `loe_question_options`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| question_id | BIGINT | INDEX |
| teacher_id | BIGINT | |
| label | VARCHAR(16) NULL | A/B/C… |
| content | LONGTEXT | |
| is_correct | TINYINT(1) | 0/1 — không trả về student trước nộp |
| sort_order | INT | |
| created_at, updated_at | DATETIME | |

#### `loe_exams`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| teacher_id | BIGINT | INDEX |
| subject_id | BIGINT NULL | |
| title | VARCHAR(255) | |
| description | LONGTEXT NULL | |
| public_slug | VARCHAR(64) | UNIQUE — đường dẫn chia sẻ |
| duration_minutes | INT NULL | |
| total_score | DECIMAL(10,2) | |
| pass_score | DECIMAL(10,2) NULL | |
| shuffle_questions | TINYINT(1) | |
| shuffle_options | TINYINT(1) | |
| status | VARCHAR(20) | `draft`/`published`/`closed` |
| opens_at, closes_at | DATETIME NULL | |
| settings_json | LONGTEXT NULL | |
| created_at, updated_at | DATETIME | |

#### `loe_exam_questions`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| exam_id | BIGINT | INDEX |
| question_id | BIGINT | INDEX |
| teacher_id | BIGINT | |
| sort_order | INT | |
| score | DECIMAL(10,2) | Điểm trong đề |
| UNIQUE(exam_id, question_id) | | |

#### `loe_exam_assignments`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| exam_id | BIGINT | INDEX |
| teacher_id | BIGINT | |
| class_id | BIGINT NULL | |
| student_id | BIGINT NULL | Gán lớp hoặc HS |
| created_at | DATETIME | |

#### `loe_attempts`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| exam_id | BIGINT | INDEX |
| teacher_id | BIGINT | |
| student_id | BIGINT NULL | Nếu map được roster |
| attempt_token_hash | CHAR(64) | SHA-256 token |
| student_name | VARCHAR(191) | Snapshot lúc vào thi |
| student_code | VARCHAR(64) NULL | |
| student_class_label | VARCHAR(191) NULL | |
| status | VARCHAR(20) | `in_progress`/`submitted`/`expired`/`graded` |
| started_at | DATETIME | |
| expires_at | DATETIME NULL | |
| submitted_at | DATETIME NULL | |
| ip_address | VARCHAR(45) NULL | |
| user_agent | VARCHAR(255) NULL | |
| created_at, updated_at | DATETIME | |

INDEX(exam_id, status), UNIQUE(attempt_token_hash).

#### `loe_attempt_questions` (snapshot)

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| attempt_id | BIGINT | INDEX |
| source_question_id | BIGINT NULL | |
| sort_order | INT | |
| type | VARCHAR(32) | |
| stem_snapshot | LONGTEXT | |
| score_max | DECIMAL(10,2) | |
| options_snapshot_json | LONGTEXT | Options + đúng/sai — chỉ server |
| settings_snapshot_json | LONGTEXT NULL | |

Bảo toàn lịch sử khi ngân hàng câu hỏi thay đổi.

#### `loe_attempt_answers`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| attempt_id | BIGINT | INDEX |
| attempt_question_id | BIGINT | INDEX |
| answer_json | LONGTEXT | Cấu trúc theo type |
| is_correct | TINYINT(1) NULL | NULL = essay chưa chấm / chưa nộp |
| score | DECIMAL(10,2) NULL | |
| auto_graded | TINYINT(1) | |
| graded_by | BIGINT NULL | Teacher WP user |
| graded_at | DATETIME NULL | |
| feedback | LONGTEXT NULL | |
| saved_at | DATETIME | Autosave |
| created_at, updated_at | DATETIME | |

UNIQUE(attempt_id, attempt_question_id).

#### `loe_results`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| attempt_id | BIGINT | UNIQUE |
| exam_id | BIGINT | INDEX |
| teacher_id | BIGINT | |
| score_total | DECIMAL(10,2) | |
| score_max | DECIMAL(10,2) | |
| percent | DECIMAL(5,2) | |
| status | VARCHAR(20) | `partial`/`final` |
| graded_at | DATETIME NULL | |
| created_at, updated_at | DATETIME | |

#### `loe_activity_logs`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| teacher_id | BIGINT NULL | |
| actor_user_id | BIGINT NULL | |
| attempt_id | BIGINT NULL | |
| action | VARCHAR(64) | |
| context_json | LONGTEXT NULL | |
| ip_address | VARCHAR(45) NULL | |
| created_at | DATETIME | INDEX |

#### `loe_import_logs`

| Cột | Kiểu | Ghi chú |
| --- | --- | --- |
| id | BIGINT PK | |
| teacher_id | BIGINT | |
| type | VARCHAR(32) | `students`/`questions`/… |
| filename | VARCHAR(255) NULL | |
| status | VARCHAR(20) | |
| summary_json | LONGTEXT NULL | |
| created_at, updated_at | DATETIME | |

### 5.3 Logic chấm điểm theo loại câu hỏi (thiết kế, code sau)

| Type | Validate | Lưu `answer_json` | Auto-grade |
| --- | --- | --- | --- |
| `multiple` | đúng 1 option id | `{ "option_id": n }` | so khớp `is_correct` |
| `true_false` | true/false | `{ "value": true\|false }` | so khớp đáp án |
| `fill` | chuỗi (normalize) | `{ "text": "..." }` | so khớp danh sách chấp nhận (case/accents theo settings) |
| `multi` | ≥1 option ids | `{ "option_ids": [] }` | exact set / partial theo settings |
| `essay` | text/html an toàn | `{ "text": "..." }` | không auto; teacher chấm |

---

## 6. REST API cần thiết

Namespace: `/wp-json/loe/v1`

### 6.1 Foundation (giai đoạn này — khi code Foundation)

| Method | Route | Ai gọi | Mục đích |
| --- | --- | --- | --- |
| GET | `/health` | public (info tối thiểu) | Plugin active, db_version |
| GET | `/me` | Teacher / Super Admin | user id, roles, capabilities |
| POST | `/auth/teacher/ping` | Teacher | Kiểm tra session + nonce |

### 6.2 Dự kiến nghiệp vụ (sau Foundation — không triển khai bây giờ)

| Nhóm | Ví dụ route |
| --- | --- |
| Classes | `GET/POST /classes`, `GET/PATCH/DELETE /classes/{id}` |
| Students | `/students`, `/classes/{id}/students`, `POST /students/import` |
| Subjects/Topics | `/subjects`, `/topics` |
| Questions | `/questions`, `/questions/{id}/options` |
| Exams | `/exams`, `/exams/{id}/questions`, `POST /exams/{id}/publish` |
| Student | `GET /public/exams/{slug}`, `POST /public/exams/{slug}/start`, `PATCH /attempts/{token}/answers`, `POST /attempts/{token}/submit` |
| Grading | `GET /exams/{id}/attempts`, `POST /attempts/{id}/grade-essay` |
| Results | `GET /exams/{id}/results`, `GET /exams/{id}/export` |
| Analytics | `GET /exams/{id}/analytics` |

Mọi route teacher: `permission_callback` + ownership.  
Route student: attempt token + rate limit; không trả `is_correct` trước nộp.

---

## 7. Giao diện (chỉ skeleton Foundation)

**Teacher Admin**

- Menu `LVT Online Exam` dưới WP Admin.
- Layout sau này: sidebar + header + cards (Bootstrap/Tailwind build assets).
- Foundation: một trang trạng thái (db version, role, health) — không form nghiệp vụ.

**Student Frontend**

- Shortcode / rewrite riêng; không dùng `wp-admin`.
- Triển khai từ module Exams/Attempts.

Plugin độc lập theme: enqueue asset có điều kiện `hook`/`screen`.

---

## 8. Lộ trình triển khai (không đổi phạm vi)

| Giai đoạn | Nội dung | Trạng thái |
| --- | --- | --- |
| **F0** | Phân tích + thiết kế (tài liệu này) | Xong |
| **F1** | Code Foundation: bootstrap, Core, Database migrator, Auth, Permissions, REST health/me, admin placeholder | Xong |
| **M2** | Classes & Students (CRUD + enroll + admin UI) | Xong |
| **M3** | Subjects & Topics | Xong |
| **M4** | Questions (+ options, types) | Xong |
| **M5** | Exams (questions, assignments, publish, public slug) | Xong |
| **M6** | Attempts (start, snapshot, answers, submit, auto-grade) | Xong |
| **M7** | Grading (essay teacher grade) | Xong |
| **M8** | Analytics (exam stats + question difficulty) | Xong |
| **M9** | ImportExport (CSV students/questions + exam results) | Xong |
| **M10** | Super Admin + Public Question Library | Xong |

Sau mỗi giai đoạn code: kiểm tra PHP lint, JS, migration, quyền, responsive (khi có UI), báo cáo file tạo/đổi.

---

## 9. Quyết định kỹ thuật đã chốt

1. **CSS framework:** Bootstrap 5 (CDN trên màn admin plugin).
2. **Composer:** không bật; autoload thủ công. ImportExport dùng **CSV UTF-8** (không PhpSpreadsheet).
3. **Plugin demo `lvt-exam`:** đã bỏ.

---

## 10. Phạm vi không làm trong Foundation code

- CRUD lớp/học sinh/câu hỏi/đề thi.
- Màn hình làm bài học sinh hoàn chỉnh.
- Excel import/export thật.
- Analytics charts.
- Thay đổi theme WordPress.

---

*Tài liệu thiết kế Foundation — LVT Online Exam. Cập nhật khi F1 bắt đầu.*
