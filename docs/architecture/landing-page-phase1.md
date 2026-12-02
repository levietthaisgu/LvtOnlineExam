# Phase 1 — Landing Page architecture

## Quyết định

- Module mới dưới `src/Modules/Landing/` + `src/PublicSite/LandingRoutes.php`.
- Templates public: `templates/public/landing/` (độc lập exam / admin).
- Assets: `assets/landing-page/{css,js}/` — không dùng `assets/admin` cho public LP.
- Lưu trữ: options `loe_landing_draft` + `loe_landing_published` (JSON sections + general). Không migration bảng.
- Front: rewrite `/loe/` + tùy chọn thay trang chủ (`general.replace_front_page`, mặc định bật).
- Preview draft: `/loe/?loe_lp_preview=1` + nonce, chỉ SA.
- SA menu: Giao diện website → Quản lý LP / Cài đặt chung / Xem trước.
- REST: `GET /landing` (published), `GET|POST /sa/landing`, publish/reset/preview URL.
- Cap: tái sử dụng `loe_manage_teachers` (SA).

## Không làm

- CMS đa trang, Teacher UI cho LP, rewrite nghiệp vụ thi.
