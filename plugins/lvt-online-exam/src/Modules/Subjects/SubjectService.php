<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Subjects;

use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Repositories\SubjectRepository;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Permissions\OwnershipGuard;
use WP_Error;

final class SubjectService
{
    private SubjectRepository $subjects;

    private OwnershipGuard $ownership;

    private TeacherAuth $auth;

    public function __construct(
        ?SubjectRepository $subjects = null,
        ?OwnershipGuard $ownership = null,
        ?TeacherAuth $auth = null
    ) {
        $this->subjects = $subjects ?? new SubjectRepository();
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
        $result = $this->subjects->listForTeacher(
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
        $owned = $this->ownership->assertOwned(TableNames::SUBJECTS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->subjects->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Subject not found.', 'lvt-online-exam'), array('status' => 404));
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
            return new WP_Error('loe_invalid', __('Subject name is required.', 'lvt-online-exam'), array('status' => 400));
        }

        $code = $this->nullableString($input['code'] ?? null);
        if ($code !== null) {
            $existing = $this->subjects->findByCode($teacherId, $code);
            if ($existing !== null) {
                return new WP_Error('loe_conflict', __('Subject code already exists.', 'lvt-online-exam'), array('status' => 409));
            }
        }

        $id = $this->subjects->create(array(
            'teacher_id' => $teacherId,
            'name' => $name,
            'code' => $code,
            'status' => $this->normalizeStatus((string) ($input['status'] ?? 'active')),
        ));

        if ($id <= 0) {
            return new WP_Error('loe_db_error', __('Could not create subject.', 'lvt-online-exam'), array('status' => 500));
        }

        return $this->get($id);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>|WP_Error
     */
    public function update(int $id, array $input): array|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::SUBJECTS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $row = $this->subjects->find($id);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Subject not found.', 'lvt-online-exam'), array('status' => 404));
        }

        $data = array();
        if (array_key_exists('name', $input)) {
            $name = trim((string) $input['name']);
            if ($name === '') {
                return new WP_Error('loe_invalid', __('Subject name is required.', 'lvt-online-exam'), array('status' => 400));
            }
            $data['name'] = $name;
        }
        if (array_key_exists('code', $input)) {
            $code = $this->nullableString($input['code']);
            if ($code !== null) {
                $existing = $this->subjects->findByCode((int) $row->teacher_id, $code);
                if ($existing !== null && (int) $existing->id !== $id) {
                    return new WP_Error('loe_conflict', __('Subject code already exists.', 'lvt-online-exam'), array('status' => 409));
                }
            }
            $data['code'] = $code;
        }
        if (array_key_exists('status', $input)) {
            $data['status'] = $this->normalizeStatus((string) $input['status']);
        }

        if ($data !== array()) {
            $this->subjects->updateRow($id, $data);
        }

        return $this->get($id);
    }

    public function delete(int $id): true|WP_Error
    {
        $owned = $this->ownership->assertOwned(TableNames::SUBJECTS, $id);
        if ($owned !== true) {
            return $owned;
        }

        $this->subjects->deleteRow($id);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(object $row, bool $withCount): array
    {
        $payload = array(
            'id' => (int) $row->id,
            'teacher_id' => (int) $row->teacher_id,
            'name' => (string) $row->name,
            'code' => $row->code !== null ? (string) $row->code : null,
            'status' => (string) $row->status,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
        );
        if ($withCount) {
            $payload['topic_count'] = $this->subjects->countTopics((int) $row->id);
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
