<?php

declare(strict_types=1);

namespace LVT\OnlineExam\Modules\Connections;

use LVT\OnlineExam\Auth\Roles;
use LVT\OnlineExam\Auth\TeacherAuth;
use LVT\OnlineExam\Database\Connection;
use LVT\OnlineExam\Database\TableNames;
use LVT\OnlineExam\Modules\Activity\ActivityLogService;
use LVT\OnlineExam\Modules\SuperAdmin\TeacherAccountService;
use WP_Error;
use WP_User;

/**
 * Teacher-to-teacher connection requests and friendships.
 */
final class ConnectionService
{
    public const REQ_PENDING = 'pending';
    public const REQ_ACCEPTED = 'accepted';
    public const REQ_REJECTED = 'rejected';
    public const REQ_CANCELLED = 'cancelled';

    public const CONN_CONNECTED = 'connected';
    public const CONN_DISCONNECTED = 'disconnected';

    private Connection $db;

    private TeacherAuth $auth;

    private NotificationService $notifications;

    private ActivityLogService $logs;

    public function __construct(
        ?Connection $db = null,
        ?TeacherAuth $auth = null,
        ?NotificationService $notifications = null,
        ?ActivityLogService $logs = null
    ) {
        $this->db = $db ?? new Connection();
        $this->auth = $auth ?? new TeacherAuth();
        $this->notifications = $notifications ?? new NotificationService($this->db, $this->auth);
        $this->logs = $logs ?? new ActivityLogService($this->db, $this->auth);
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function discover(string $search = '', int $page = 1, int $perPage = 12): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }

        $excluded = $this->excludedDiscoverIds($me);
        $excluded[] = $me;
        $excluded = array_values(array_unique(array_map('intval', $excluded)));

        $page = max(1, $page);
        $perPage = min(48, max(1, $perPage));

        $args = array(
            'role' => Roles::TEACHER,
            'number' => 200,
            'orderby' => 'registered',
            'order' => 'DESC',
            'fields' => array('ID'),
            'exclude' => $excluded,
        );
        if ($search !== '') {
            $args['search'] = '*' . sanitize_text_field($search) . '*';
            $args['search_columns'] = array('user_login', 'display_name');
        }

        $query = new \WP_User_Query($args);
        $ids = array();
        foreach ($query->get_results() as $row) {
            $id = is_object($row) ? (int) $row->ID : (int) $row;
            if ($id <= 0 || !TeacherAccountService::isUsable($id)) {
                continue;
            }
            // Exclude administrators mistakenly sharing teacher role path — only pure teachers / teacher role.
            $user = get_user_by('id', $id);
            if (!$user instanceof WP_User || !in_array(Roles::TEACHER, (array) $user->roles, true)) {
                continue;
            }
            if (user_can($user, 'manage_options') || user_can($user, \LVT\OnlineExam\Permissions\Capabilities::MANAGE_ALL)) {
                continue;
            }
            $ids[] = $id;
        }

        $total = count($ids);
        $slice = array_slice($ids, ($page - 1) * $perPage, $perPage);
        $items = array();
        foreach ($slice as $id) {
            $card = $this->publicCard($id);
            if ($card !== null) {
                $items[] = $card;
            }
        }

        return array(
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function listConnections(string $search = '', int $page = 1, int $perPage = 12): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }

        $table = $this->db->table(TableNames::TEACHER_CONNECTIONS);
        $rows = $this->db->getResults(
            "SELECT * FROM {$table} WHERE status = %s AND (teacher_id_1 = %d OR teacher_id_2 = %d) ORDER BY updated_at DESC, id DESC",
            self::CONN_CONNECTED,
            $me,
            $me
        ) ?? array();

        $items = array();
        foreach ($rows as $row) {
            $peerId = (int) $row->teacher_id_1 === $me ? (int) $row->teacher_id_2 : (int) $row->teacher_id_1;
            $card = $this->publicCard($peerId);
            if ($card === null) {
                continue;
            }
            if ($search !== '') {
                $hay = mb_strtolower($card['display_name'] . ' ' . $card['username']);
                if (!str_contains($hay, mb_strtolower($search))) {
                    continue;
                }
            }
            $card['connection_id'] = (int) $row->id;
            $card['connected_at'] = (string) $row->created_at;
            $items[] = $card;
        }

        $total = count($items);
        $page = max(1, $page);
        $perPage = min(48, max(1, $perPage));
        $slice = array_slice($items, ($page - 1) * $perPage, $perPage);

        return array(
            'items' => $slice,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function listSent(int $page = 1, int $perPage = 12): array|WP_Error
    {
        return $this->listRequests('sent', $page, $perPage);
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    public function listReceived(int $page = 1, int $perPage = 12): array|WP_Error
    {
        return $this->listRequests('received', $page, $perPage);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function sendRequest(int $receiverId): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }
        if ($receiverId <= 0 || $receiverId === $me) {
            return new WP_Error('loe_invalid', __('Không thể kết nối với chính mình.', 'lvt-online-exam'), array('status' => 400));
        }
        if (!$this->isEligibleTeacher($receiverId)) {
            return new WP_Error('loe_not_found', __('Giáo viên không tồn tại hoặc không hoạt động.', 'lvt-online-exam'), array('status' => 404));
        }
        if ($this->areConnected($me, $receiverId)) {
            return new WP_Error('loe_conflict', __('Hai giáo viên đã kết nối.', 'lvt-online-exam'), array('status' => 409));
        }

        // If reverse pending exists, accept it (mutual invite race).
        $reverse = $this->findRequest($receiverId, $me, self::REQ_PENDING);
        if ($reverse !== null) {
            return $this->acceptRequest((int) $reverse['id']);
        }

        $existing = $this->findRequest($me, $receiverId, null);
        $now = gmdate('Y-m-d H:i:s');
        if ($existing !== null) {
            if (($existing['status'] ?? '') === self::REQ_PENDING) {
                return new WP_Error('loe_conflict', __('Lời mời đang chờ xử lý.', 'lvt-online-exam'), array('status' => 409));
            }
            $this->db->update(TableNames::TEACHER_CONNECTION_REQUESTS, array(
                'status' => self::REQ_PENDING,
                'updated_at' => $now,
                'responded_at' => null,
            ), array('id' => (int) $existing['id']));
            $id = (int) $existing['id'];
        } else {
            $id = $this->db->insert(TableNames::TEACHER_CONNECTION_REQUESTS, array(
                'sender_teacher_id' => $me,
                'receiver_teacher_id' => $receiverId,
                'status' => self::REQ_PENDING,
                'created_at' => $now,
                'updated_at' => $now,
                'responded_at' => null,
            ));
            if ($id <= 0) {
                return new WP_Error('loe_db_error', __('Không tạo được lời mời.', 'lvt-online-exam'), array('status' => 500));
            }
        }

        $meCard = $this->publicCard($me);
        $this->notifications->create(
            $receiverId,
            'connection_request',
            __('Lời mời kết nối giáo viên', 'lvt-online-exam'),
            sprintf(
                /* translators: %s display name */
                __('%s muốn kết nối với bạn.', 'lvt-online-exam'),
                $meCard['display_name'] ?? ('#' . $me)
            ),
            array('request_id' => $id, 'sender_id' => $me)
        );

        $this->logs->record('connection.request_sent', null, array(
            'request_id' => $id,
            'receiver_id' => $receiverId,
        ));

        $req = $this->getRequestById($id);

        return $req ?? array('id' => $id, 'status' => self::REQ_PENDING);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function cancelRequest(int $requestId): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }
        $req = $this->getRequestById($requestId);
        if ($req === null) {
            return new WP_Error('loe_not_found', __('Không tìm thấy lời mời.', 'lvt-online-exam'), array('status' => 404));
        }
        if ((int) $req['sender_teacher_id'] !== $me) {
            return new WP_Error('loe_forbidden', __('Chỉ người gửi mới được hủy lời mời.', 'lvt-online-exam'), array('status' => 403));
        }
        if (($req['status'] ?? '') !== self::REQ_PENDING) {
            return new WP_Error('loe_invalid', __('Lời mời không còn ở trạng thái chờ.', 'lvt-online-exam'), array('status' => 400));
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->update(TableNames::TEACHER_CONNECTION_REQUESTS, array(
            'status' => self::REQ_CANCELLED,
            'updated_at' => $now,
            'responded_at' => $now,
        ), array('id' => $requestId));

        $this->logs->record('connection.request_cancelled', null, array('request_id' => $requestId));

        return $this->getRequestById($requestId) ?? array('id' => $requestId, 'status' => self::REQ_CANCELLED);
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function acceptRequest(int $requestId): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }
        $req = $this->getRequestById($requestId);
        if ($req === null) {
            return new WP_Error('loe_not_found', __('Không tìm thấy lời mời.', 'lvt-online-exam'), array('status' => 404));
        }
        if ((int) $req['receiver_teacher_id'] !== $me) {
            return new WP_Error('loe_forbidden', __('Chỉ người nhận mới được chấp nhận.', 'lvt-online-exam'), array('status' => 403));
        }
        if (($req['status'] ?? '') !== self::REQ_PENDING) {
            return new WP_Error('loe_invalid', __('Lời mời không còn ở trạng thái chờ.', 'lvt-online-exam'), array('status' => 400));
        }

        $sender = (int) $req['sender_teacher_id'];
        if (!$this->isEligibleTeacher($sender)) {
            return new WP_Error('loe_invalid', __('Người gửi không còn hoạt động.', 'lvt-online-exam'), array('status' => 400));
        }

        $wpdb = $this->db->wpdb();
        $wpdb->query('START TRANSACTION');
        try {
            $now = gmdate('Y-m-d H:i:s');
            $this->db->update(TableNames::TEACHER_CONNECTION_REQUESTS, array(
                'status' => self::REQ_ACCEPTED,
                'updated_at' => $now,
                'responded_at' => $now,
            ), array('id' => $requestId));

            // Cancel reverse pending if any.
            $reverse = $this->findRequest($me, $sender, self::REQ_PENDING);
            if ($reverse !== null) {
                $this->db->update(TableNames::TEACHER_CONNECTION_REQUESTS, array(
                    'status' => self::REQ_CANCELLED,
                    'updated_at' => $now,
                    'responded_at' => $now,
                ), array('id' => (int) $reverse['id']));
            }

            $a = min($me, $sender);
            $b = max($me, $sender);
            $connTable = $this->db->table(TableNames::TEACHER_CONNECTIONS);
            $existing = $this->db->getRow(
                "SELECT * FROM {$connTable} WHERE teacher_id_1 = %d AND teacher_id_2 = %d",
                $a,
                $b
            );
            if ($existing) {
                $this->db->update(TableNames::TEACHER_CONNECTIONS, array(
                    'status' => self::CONN_CONNECTED,
                    'updated_at' => $now,
                ), array('id' => (int) $existing->id));
                $connectionId = (int) $existing->id;
            } else {
                $connectionId = $this->db->insert(TableNames::TEACHER_CONNECTIONS, array(
                    'teacher_id_1' => $a,
                    'teacher_id_2' => $b,
                    'status' => self::CONN_CONNECTED,
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }

            $wpdb->query('COMMIT');
        } catch (\Throwable $e) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('loe_db_error', __('Không chấp nhận được lời mời.', 'lvt-online-exam'), array('status' => 500));
        }

        $meCard = $this->publicCard($me);
        $this->notifications->create(
            $sender,
            'connection_accepted',
            __('Kết nối thành công', 'lvt-online-exam'),
            sprintf(
                /* translators: %s display name */
                __('%s đã chấp nhận lời mời kết nối.', 'lvt-online-exam'),
                $meCard['display_name'] ?? ('#' . $me)
            ),
            array('request_id' => $requestId, 'peer_id' => $me)
        );

        $this->logs->record('connection.accepted', null, array(
            'request_id' => $requestId,
            'peer_id' => $sender,
            'connection_id' => $connectionId ?? 0,
        ));

        return array(
            'request' => $this->getRequestById($requestId),
            'connection_id' => $connectionId ?? 0,
        );
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function rejectRequest(int $requestId): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }
        $req = $this->getRequestById($requestId);
        if ($req === null) {
            return new WP_Error('loe_not_found', __('Không tìm thấy lời mời.', 'lvt-online-exam'), array('status' => 404));
        }
        if ((int) $req['receiver_teacher_id'] !== $me) {
            return new WP_Error('loe_forbidden', __('Chỉ người nhận mới được từ chối.', 'lvt-online-exam'), array('status' => 403));
        }
        if (($req['status'] ?? '') !== self::REQ_PENDING) {
            return new WP_Error('loe_invalid', __('Lời mời không còn ở trạng thái chờ.', 'lvt-online-exam'), array('status' => 400));
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->update(TableNames::TEACHER_CONNECTION_REQUESTS, array(
            'status' => self::REQ_REJECTED,
            'updated_at' => $now,
            'responded_at' => $now,
        ), array('id' => $requestId));

        $this->logs->record('connection.rejected', null, array('request_id' => $requestId));

        return $this->getRequestById($requestId) ?? array('id' => $requestId, 'status' => self::REQ_REJECTED);
    }

    /**
     * @return array{disconnected: bool}|WP_Error
     */
    public function disconnect(int $connectionId): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }
        $table = $this->db->table(TableNames::TEACHER_CONNECTIONS);
        $row = $this->db->getRow("SELECT * FROM {$table} WHERE id = %d", $connectionId);
        if ($row === null) {
            return new WP_Error('loe_not_found', __('Không tìm thấy kết nối.', 'lvt-online-exam'), array('status' => 404));
        }
        if ((int) $row->teacher_id_1 !== $me && (int) $row->teacher_id_2 !== $me) {
            return new WP_Error('loe_forbidden', __('Không thể hủy kết nối của người khác.', 'lvt-online-exam'), array('status' => 403));
        }
        if ((string) $row->status !== self::CONN_CONNECTED) {
            return array('disconnected' => true);
        }

        $this->db->update(TableNames::TEACHER_CONNECTIONS, array(
            'status' => self::CONN_DISCONNECTED,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ), array('id' => $connectionId));

        $this->logs->record('connection.disconnected', null, array('connection_id' => $connectionId));

        return array('disconnected' => true);
    }

    /**
     * @return array{discover: int, connected: int, pending_received: int, pending_sent: int, unread_notifications: int}|WP_Error
     */
    public function badge(): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }
        $reqTable = $this->db->table(TableNames::TEACHER_CONNECTION_REQUESTS);
        $connTable = $this->db->table(TableNames::TEACHER_CONNECTIONS);
        $notifTable = $this->db->table(TableNames::NOTIFICATIONS);

        $discover = $this->discover('', 1, 1);
        $discoverTotal = $discover instanceof WP_Error ? 0 : (int) ($discover['total'] ?? 0);

        return array(
            'discover' => $discoverTotal,
            'connected' => (int) $this->db->getVar(
                "SELECT COUNT(*) FROM {$connTable} WHERE status = %s AND (teacher_id_1 = %d OR teacher_id_2 = %d)",
                self::CONN_CONNECTED,
                $me,
                $me
            ),
            'pending_received' => (int) $this->db->getVar(
                "SELECT COUNT(*) FROM {$reqTable} WHERE receiver_teacher_id = %d AND status = %s",
                $me,
                self::REQ_PENDING
            ),
            'pending_sent' => (int) $this->db->getVar(
                "SELECT COUNT(*) FROM {$reqTable} WHERE sender_teacher_id = %d AND status = %s",
                $me,
                self::REQ_PENDING
            ),
            'unread_notifications' => (int) $this->db->getVar(
                "SELECT COUNT(*) FROM {$notifTable} WHERE user_id = %d AND is_read = 0",
                $me
            ),
        );
    }

    /**
     * @return list<int>
     */
    private function excludedDiscoverIds(int $me): array
    {
        $ids = array();
        $connTable = $this->db->table(TableNames::TEACHER_CONNECTIONS);
        $rows = $this->db->getResults(
            "SELECT teacher_id_1, teacher_id_2 FROM {$connTable} WHERE status = %s AND (teacher_id_1 = %d OR teacher_id_2 = %d)",
            self::CONN_CONNECTED,
            $me,
            $me
        ) ?? array();
        foreach ($rows as $row) {
            $ids[] = (int) $row->teacher_id_1 === $me ? (int) $row->teacher_id_2 : (int) $row->teacher_id_1;
        }

        $reqTable = $this->db->table(TableNames::TEACHER_CONNECTION_REQUESTS);
        $pending = $this->db->getResults(
            "SELECT sender_teacher_id, receiver_teacher_id FROM {$reqTable} WHERE status = %s AND (sender_teacher_id = %d OR receiver_teacher_id = %d)",
            self::REQ_PENDING,
            $me,
            $me
        ) ?? array();
        foreach ($pending as $row) {
            $ids[] = (int) $row->sender_teacher_id === $me ? (int) $row->receiver_teacher_id : (int) $row->sender_teacher_id;
        }

        return $ids;
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int}|WP_Error
     */
    private function listRequests(string $direction, int $page, int $perPage): array|WP_Error
    {
        $me = $this->requireTeacher();
        if ($me instanceof WP_Error) {
            return $me;
        }
        $table = $this->db->table(TableNames::TEACHER_CONNECTION_REQUESTS);
        $column = $direction === 'sent' ? 'sender_teacher_id' : 'receiver_teacher_id';
        $peerColumn = $direction === 'sent' ? 'receiver_teacher_id' : 'sender_teacher_id';
        $total = (int) $this->db->getVar(
            "SELECT COUNT(*) FROM {$table} WHERE {$column} = %d AND status = %s",
            $me,
            self::REQ_PENDING
        );
        $page = max(1, $page);
        $perPage = min(48, max(1, $perPage));
        $offset = ($page - 1) * $perPage;
        $rows = $this->db->getResults(
            "SELECT * FROM {$table} WHERE {$column} = %d AND status = %s ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d",
            $me,
            self::REQ_PENDING,
            $perPage,
            $offset
        ) ?? array();

        $items = array();
        foreach ($rows as $row) {
            $peerId = (int) $row->{$peerColumn};
            $card = $this->publicCard($peerId);
            if ($card === null) {
                continue;
            }
            $items[] = array_merge($card, array(
                'request_id' => (int) $row->id,
                'status' => (string) $row->status,
                'created_at' => (string) $row->created_at,
                'sender_teacher_id' => (int) $row->sender_teacher_id,
                'receiver_teacher_id' => (int) $row->receiver_teacher_id,
            ));
        }

        return array(
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        );
    }

    private function requireTeacher(): int|WP_Error
    {
        $id = $this->auth->currentTeacherId();
        if ($id === null) {
            return new WP_Error('loe_forbidden', __('Teacher authentication required.', 'lvt-online-exam'), array('status' => 401));
        }
        if ($this->auth->isSuperAdmin()) {
            // SA uses separate menus; connections are teacher community only.
            return new WP_Error('loe_forbidden', __('Chỉ giáo viên mới dùng Kết nối giáo viên.', 'lvt-online-exam'), array('status' => 403));
        }
        if (!TeacherAccountService::isUsable($id)) {
            return new WP_Error('loe_forbidden', __('Tài khoản không hoạt động.', 'lvt-online-exam'), array('status' => 403));
        }

        return $id;
    }

    private function isEligibleTeacher(int $userId): bool
    {
        $user = get_user_by('id', $userId);
        if (!$user instanceof WP_User) {
            return false;
        }
        if (!in_array(Roles::TEACHER, (array) $user->roles, true)) {
            return false;
        }
        if (user_can($user, 'manage_options') || user_can($user, \LVT\OnlineExam\Permissions\Capabilities::MANAGE_ALL)) {
            return false;
        }

        return TeacherAccountService::isUsable($userId);
    }

    private function areConnected(int $a, int $b): bool
    {
        $x = min($a, $b);
        $y = max($a, $b);
        $table = $this->db->table(TableNames::TEACHER_CONNECTIONS);
        $status = $this->db->getVar(
            "SELECT status FROM {$table} WHERE teacher_id_1 = %d AND teacher_id_2 = %d",
            $x,
            $y
        );

        return $status === self::CONN_CONNECTED;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findRequest(int $sender, int $receiver, ?string $status): ?array
    {
        $table = $this->db->table(TableNames::TEACHER_CONNECTION_REQUESTS);
        if ($status === null) {
            $row = $this->db->getRow(
                "SELECT * FROM {$table} WHERE sender_teacher_id = %d AND receiver_teacher_id = %d",
                $sender,
                $receiver
            );
        } else {
            $row = $this->db->getRow(
                "SELECT * FROM {$table} WHERE sender_teacher_id = %d AND receiver_teacher_id = %d AND status = %s",
                $sender,
                $receiver,
                $status
            );
        }
        if ($row === null) {
            return null;
        }

        return $this->requestToArray($row);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getRequestById(int $id): ?array
    {
        $table = $this->db->table(TableNames::TEACHER_CONNECTION_REQUESTS);
        $row = $this->db->getRow("SELECT * FROM {$table} WHERE id = %d", $id);
        if ($row === null) {
            return null;
        }

        return $this->requestToArray($row);
    }

    /**
     * @return array<string, mixed>
     */
    private function requestToArray(object $row): array
    {
        return array(
            'id' => (int) $row->id,
            'sender_teacher_id' => (int) $row->sender_teacher_id,
            'receiver_teacher_id' => (int) $row->receiver_teacher_id,
            'status' => (string) $row->status,
            'created_at' => (string) $row->created_at,
            'updated_at' => (string) $row->updated_at,
            'responded_at' => $row->responded_at !== null ? (string) $row->responded_at : null,
        );
    }

    /**
     * Public teacher card — no email/phone.
     *
     * @return array<string, mixed>|null
     */
    private function publicCard(int $userId): ?array
    {
        $user = get_user_by('id', $userId);
        if (!$user instanceof WP_User) {
            return null;
        }

        return array(
            'id' => $userId,
            'display_name' => $user->display_name !== '' ? $user->display_name : $user->user_login,
            'username' => $user->user_login,
            'avatar_url' => get_avatar_url($userId, array('size' => 128)),
            'role_label' => __('Giáo viên', 'lvt-online-exam'),
            'status' => TeacherAccountService::statusForUser($userId),
            'registered_at' => (string) $user->user_registered,
        );
    }
}
