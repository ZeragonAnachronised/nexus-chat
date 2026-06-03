<?php

class ModerationService
{
    public static function isUserBlocked(PDO $pdo, int $userId): bool
    {
        $stmt = $pdo->prepare('SELECT is_blocked FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? ((int) $row['is_blocked'] === 1) : false;
    }

    public static function ensureUserNotBlocked(PDO $pdo, int $userId): void
    {
        if (self::isUserBlocked($pdo, $userId)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'blocked_user'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    public static function isAdmin(PDO $pdo, int $userId): bool
    {
        $stmt = $pdo->prepare('SELECT is_admin FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? ((int) $row['is_admin'] === 1) : false;
    }

    public static function createMessageReport(
        PDO $pdo,
        string $chatType,
        int $messageId,
        int $reporterUserId,
        string $reasonCode,
        string $reasonText
    ): bool {
        if (!in_array($chatType, ['private', 'group'], true) || $messageId <= 0) {
            return false;
        }

        if ($chatType === 'private') {
            $stmt = $pdo->prepare(
                'SELECT pm.sender_id AS reported_user_id, pm.chat_id
                 FROM private_messages pm
                 WHERE pm.id = ?
                 LIMIT 1'
            );
            $stmt->execute([$messageId]);
            $message = $stmt->fetch();
            if (!$message || !isUserInChat($pdo, $reporterUserId, (int) $message['chat_id'])) {
                return false;
            }
        } else {
            $stmt = $pdo->prepare(
                'SELECT gm.sender_id AS reported_user_id, gm.group_chat_id
                 FROM group_messages gm
                 WHERE gm.id = ?
                 LIMIT 1'
            );
            $stmt->execute([$messageId]);
            $message = $stmt->fetch();
            if (!$message || !isUserInGroupChat($pdo, $reporterUserId, (int) $message['group_chat_id'])) {
                return false;
            }
        }

        $reportedUserId = (int) $message['reported_user_id'];
        if ($reportedUserId <= 0 || $reportedUserId === $reporterUserId) {
            return false;
        }

        $ins = $pdo->prepare(
            'INSERT INTO message_reports (
                chat_type, message_id, reported_user_id, reporter_user_id, reason_code, reason_text
             ) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE reason_code = VALUES(reason_code), reason_text = VALUES(reason_text)'
        );

        $ins->execute([
            $chatType,
            $messageId,
            $reportedUserId,
            $reporterUserId,
            $reasonCode,
            $reasonText !== '' ? $reasonText : null,
        ]);

        return true;
    }
}
