<?php

require_once __DIR__ . '/ModerationService.php';

class AdminService
{
    public static function requireAdmin(PDO $pdo, int $userId): void
    {
        if (!ModerationService::isAdmin($pdo, $userId)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'admin_required'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    public static function writeAudit(PDO $pdo, int $actorUserId, ?int $targetUserId, string $actionType, array $payload = []): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO admin_audit_log (actor_user_id, target_user_id, action_type, action_payload)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $actorUserId,
            $targetUserId,
            $actionType,
            json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
    }

    public static function blockUser(PDO $pdo, int $actorUserId, int $targetUserId, string $reason): bool
    {
        $stmt = $pdo->prepare(
            'UPDATE users
             SET is_blocked = 1, blocked_at = NOW(), blocked_reason = ?, blocked_by_user_id = ?
             WHERE id = ?'
        );
        $stmt->execute([mb_substr($reason, 0, 255), $actorUserId, $targetUserId]);
        if ($stmt->rowCount() <= 0) {
            return false;
        }
        self::writeAudit($pdo, $actorUserId, $targetUserId, 'block_user', ['reason' => $reason]);
        return true;
    }
}
