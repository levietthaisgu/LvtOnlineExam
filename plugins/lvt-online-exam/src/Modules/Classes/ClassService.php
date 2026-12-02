<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Classes;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Repositories\ClassRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class ClassService
{
    private ClassRepository $classes;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?ClassRepository $classes = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->classes = $classes ?? new ClassRepository();
        $this->ownership = $ownership ?? new OwnershipGuard();
        $this->auth = $auth ?? new TeacherAuth();
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function list(int $page = 1, int $perPage = 20, string $search = '', string $status = ''): array|WP_Error
    {
        $teacherId = $this->auth->currentTeacherId();
        if ($teacherId === null) {
            return new WP_Error('loe_forbidden', __('Not authenticated.', 'lvt-online-exam'), array('status' => 401));
        }

        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));
        $result = $this->classes->listForTeacher(
            $teacherId,
            $this->auth->isSuperAdmin(),
            $page,
            $perPage,
            $search,
            $status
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
        $owned = $this->ownership->assertOwned(TableNames::CLASSES, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->classes->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Class not found.', 'lvt-online-exam'), array('status' => 404));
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

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            return new WP_Error('loe_invalid', __('Class name is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $status = $this->normalizeStatus((string) ($input['status'] ?? 'active'));
        $id = $this->classes->create(array(
            'teacher_id' => $teacherId,
            'name' => $name,
            'code' => $this->nullableString($input['code'] ?? null),
            'academic_year' => $this->nullableString($input['academic_year'] ?? null),
            'status' => $status,
        ));

        if ($id <= 0) {
            return new WP_Error('loe_db_error', __('Could not create class.', 'lvt-online-exam'), array('status' => 500));
        }

        return $this->get($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function update(int $id, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::CLASSES, $id);
        if ($owned !== true) {
            return $owned;
        }

        $data = array();
        if (array_key_exists('name', $input)) {
            $name = trim((string) $input['name']);
            if ($name === '') {
                return new WP_Error('loe_invalid', __('Class name is required.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['name'] = $name;
        }
        if (array_key_exists('code', $input)) {
            $data['code'] = $this->nullableString($input['code']);
        }
        if (array_key_exists('academic_year', $input)) {
            $data['academic_year'] = $this->nullableString($input['academic_year']);
        }
        if (array_key_exists('status', $input)) {
            $data['status'] = $this->normalizeStatus((string) $input['status']);
        }

        if ($data === array()) {
            return $this->get($id);
        }

        $this->classes->updateRow($id, $data);

        return $this->get($id);
    }

    public function delete(int $id): true|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::CLASSES, $id);
        if ($owned !== true) {
            return $owned;
        }

        $this->classes->deleteRow($id);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(object $row, bool $withCount = false): array
    {
        $payload = array(
            'id' => (int) $row->id,
            'teacher_id' => (int) $row->teacher_id,
            'name' => (string) $row->name,
            'code' => $row->code !== null ? (string) $row->code : null,
            'academic_year' => $row->academic_year !== null ? (string) $row->academic_year : null,
            'status' => (string) $row->status,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );

        if ($withCount) {
            $payload['student_count'] = $this->classes->countStudents((int) $row->id);
        }

        return $payload;
    }

    private function normalizeStatus(string $status): string
    {
        $status = strtolower(trim($status));

        return in_array($status, array('active', 'archived'), true) ? $status : 'active';
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
