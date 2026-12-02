<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Students;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Repositories\ClassRepository;
use LVT\OnlineExam\Database\Repositories\StudentRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class StudentService
{
    private StudentRepository $students;

    private ClassRepository $classes;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?StudentRepository $students = null,
        ?ClassRepository $classes = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->students = $students ?? new StudentRepository();
        $this->classes = $classes ?? new ClassRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function list(int $page = 1, int $perPage = 20, string $search = '', ?int $classId = null): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        if ($classId !== null && $classId > 0) {
            $owned = $this->ownership->assertOwned(TableNames::CLASSES, $classId);
            if ($owned !== true) {
                return $owned;
            }
        }

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $result = $this->students->listForTeacher(
            $teacherId,
            $this->auth->isSuperAdmin(),
            $page,
            $perPage,
            $search,
            $classId
        );

        $items = array();
        foreach ($result['items'] as $row) {
            $items[] = $this->toArray($row, true);
        }

        return array(
            'items' => $items,
            'total' => $result['total'],
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function get(int $id): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::STUDENTS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->students->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Student not found.', 'lvt-online-exam'), array('status' => 404));
        }

        return $this->toArray($row, true);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function create(array $input): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $fullName = trim((string) ($input['full_name'] ?? ''));
        if ($fullName === '') {
            return new WP_Error('loe_invalid', __('Student name is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $code = $this->nullableString($input['student_code'] ?? null);
        if ($code !== null) {
            $existing = $this->students->findByCode($teacherId, $code);
            if ($existing !== null) {
                return new WP_Error('loe_conflict', __('Student code already exists.', 'lvt-online-exam'), array('status' => 409));
            }
        }

        $metaJson = $this->encodeMeta($input['meta'] ?? null);
        if ($metaJson instanceof WP_Error) {
            return $metaJson;
        }

        $id = $this->students->create(array(
            'teacher_id' => $teacherId,
            'student_code' => $code,
            'full_name' => $fullName,
            'email' => $this->nullableString($input['email'] ?? null),
            'phone' => $this->nullableString($input['phone'] ?? null),
            'meta_json' => $metaJson,
        ));

        if ($id <= 0) {
            return new WP_Error('loe_db_error', __('Could not create student.', 'lvt-online-exam'), array('status' => 500));
        }

        $classId = isset($input['class_id']) ? (int) $input['class_id'] : 0;
        if ($classId > 0) {
            $enroll = $this->enroll($classId, $id);
            if ($enroll instanceof WP_Error) {
                return $enroll;
            }
        }

        return $this->get($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function update(int $id, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::STUDENTS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->students->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Student not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $data = array();
        if (array_key_exists('full_name', $input)) {
            $fullName = trim((string) $input['full_name']);
            if ($fullName === '') {
                return new WP_Error('loe_invalid', __('Student name is required.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['full_name'] = $fullName;
        }
        if (array_key_exists('student_code', $input)) {
            $code = $this->nullableString($input['student_code']);
            if ($code !== null) {
                $existing = $this->students->findByCode((int) $row->teacher_id, $code);
                if ($existing !== null && (int) $existing->id !== $id) {
                    return new WP_Error('loe_conflict', __('Student code already exists.', 'lvt-online-exam'), array('status' => 409));
                }
            }
            $data['student_code'] = $code;
        }
        if (array_key_exists('email', $input)) {
            $data['email'] = $this->nullableString($input['email']);
        }
        if (array_key_exists('phone', $input)) {
            $data['phone'] = $this->nullableString($input['phone']);
        }
        if (array_key_exists('meta', $input)) {
            $metaJson = $this->encodeMeta($input['meta']);
            if ($metaJson instanceof WP_Error) {
                return $metaJson;
            }
            $data['meta_json'] = $metaJson;
        }

        if ($data !== array()) {
            $this->students->updateRow($id, $data);
        }

        return $this->get($id);
    }

    public function delete(int $id): true|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::STUDENTS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $this->students->deleteRow($id);

        return true;
    }

    /**
     * @return list<array<string, mixed>>|WP_Error
     */
    public function listForClass(int $classId): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::CLASSES, $classId);
        if ($owned !== true) {
            return $owned;
        }

        $items = array();
        foreach ($this->students->listByClass($classId) as $row) {
            $payload = $this->toArray($row, false);
            $payload['enrolled_at'] = isset($row->enrolled_at) ? (string) $row->enrolled_at : null;
            $items[] = $payload;
        }

        return $items;
    }

    public function enroll(int $classId, int $studentId): true|WP_Error
    {
        $classOwned = $this->ownership->assertOwned(TableNames::CLASSES, $classId);
        if ($classOwned !== true) {
            return $classOwned;
        }
        $studentOwned = $this->ownership->assertOwned(TableNames::STUDENTS, $studentId);
        if ($studentOwned !== true) {
            return $studentOwned;
        }

        $class = $this->classes->find($classId);
        $student = $this->students->find($studentId);
        if ($class === null || $student === null) {
            return new WP_Error('loe_not_found', __('Class or student not found.', 'lvt-online-exam'), array('status' => 404));
        }

        if ((int) $class->teacher_id !== (int) $student->teacher_id && !$this->auth->isSuperAdmin()) {
            return new WP_Error('loe_forbidden', __('Class and student must belong to the same teacher.', 'lvt-online-exam'), array('status' => 403));
        }

        $this->students->enroll($classId, $studentId, (int) $class->teacher_id);

        return true;
    }

    public function unenroll(int $classId, int $studentId): true|WP_Error
    {
        $classOwned = $this->ownership->assertOwned(TableNames::CLASSES, $classId);
        if ($classOwned !== true) {
            return $classOwned;
        }
        $studentOwned = $this->ownership->assertOwned(TableNames::STUDENTS, $studentId);
        if ($studentOwned !== true) {
            return $studentOwned;
        }

        $this->students->unenroll($classId, $studentId);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(object $row, bool $withClasses): array
    {
        $meta = null;
        if (!empty($row->meta_json)) {
            $decoded = json_decode((string) $row->meta_json, true);
            $meta = is_array($decoded) ? $decoded : null;
        }

        $payload = array(
            'id' => (int) $row->id,
            'teacher_id' => (int) $row->teacher_id,
            'student_code' => $row->student_code !== null ? (string) $row->student_code : null,
            'full_name' => (string) $row->full_name,
            'email' => $row->email !== null ? (string) $row->email : null,
            'phone' => $row->phone !== null ? (string) $row->phone : null,
            'meta' => $meta,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );

        if ($withClasses) {
            $payload['class_ids'] = $this->students->classIdsForStudent((int) $row->id);
        }

        return $payload;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function encodeMeta(mixed $meta): string|null|WP_Error
    {
        if ($meta === null || $meta === '') {
            return null;
        }
        if (is_string($meta)) {
            $decoded = json_decode($meta, true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
                return new WP_Error('loe_invalid', __('meta must be a JSON object.', 'lvt-online-exam'), array('status' => 400));
            }
            $meta = $decoded;
        }
        if (!is_array($meta)) {
            return new WP_Error('loe_invalid', __('meta must be an object.', 'lvt-online-exam'), array('status' => 400));
        }

        return wp_json_encode($meta);
    }
}
