# Multi-role accounts (Teacher / Tutor / Parent)

## Audit snapshot (Phase 1)

| Area | Current state | Change |
|------|---------------|--------|
| Identity | WP users; `teacher_id` = WP user ID | Keep column name; treat as **owner user id** |
| Roles | Only `loe_teacher` | Add `loe_tutor`, `loe_parent` (one WP role each) |
| Caps | `Capabilities::forTeacher()` | Per-role maps; SA caps unchanged |
| Register | Lead → SA approve → `loe_teacher` | Lead stores `requested_role` + profile + password hash |
| Menus | Cap-gated teacher menu | Same shell; labels/items by role + caps |
| Connections | Teacher↔teacher only | Eligible: teacher, tutor, parent |
| SA list | Teachers (+ admins) | Filter by account role; role-change queue |

## Compatibility

- Do **not** rename `teacher_id` columns in this phase.
- `TeacherAuth::currentTeacherId()` remains the logged-in owner id (all account roles).
- `me` payload adds `account_role` / `account_role_label`.
- Existing `loe_teacher` users are backfilled to profile role `teacher`.

## Single-role rule

- WP `set_role()` assigns exactly one LOE role.
- Role changes only via SA-approved `role_change_requests`.
- No public/REST endpoint accepts a client-supplied role for privilege escalation.

## Profile storage

Table `loe_user_profiles`: `user_id`, `account_role`, `phone`, `avatar_id`, `profile_json`.

Registration leads gain: `requested_role`, `password_hash`, `profile_json`.
