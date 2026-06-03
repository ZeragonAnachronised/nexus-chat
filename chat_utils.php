<?php
require_once 'media_utils.php';

function getCurrentUser(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT id, nickname, user_tag, email, status_text, avatar_path, theme_preference, is_admin, is_blocked FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if ($row) {
        $row['avatar_url'] = buildAvatarUrl((int) $row['id']);
        $row['theme_preference'] = $row['theme_preference'] ?: 'light';
    }
    return $row ?: null;
}

function getGroupAvatarPath(PDO $pdo, int $groupId): ?string
{
    $stmt = $pdo->prepare('SELECT avatar_path FROM group_chats WHERE id = ?');
    $stmt->execute([$groupId]);
    $row = $stmt->fetch();
    if (!$row || !$row['avatar_path']) {
        return null;
    }
    return (string) $row['avatar_path'];
}

function getUserChats(PDO $pdo, int $userId): array
{
    $privateStmt = $pdo->prepare(
        'SELECT
            c.id AS chat_id,
            "private" AS chat_type,
            u.id AS partner_id,
            u.nickname AS title,
            u.avatar_path,
            lm.message_text AS last_message,
            lm.image_path AS last_image_path,
            lm.created_at AS last_time,
            0 AS is_group_creator,
            (
                SELECT COUNT(*)
                FROM private_messages unread_pm
                LEFT JOIN private_message_reads pmr
                    ON pmr.message_id = unread_pm.id AND pmr.user_id = ?
                WHERE unread_pm.chat_id = c.id
                  AND unread_pm.sender_id <> ?
                  AND pmr.message_id IS NULL
            ) AS unread_count,
            (
                SELECT MIN(unread_pm.id)
                FROM private_messages unread_pm
                LEFT JOIN private_message_reads pmr
                    ON pmr.message_id = unread_pm.id AND pmr.user_id = ?
                WHERE unread_pm.chat_id = c.id
                  AND unread_pm.sender_id <> ?
                  AND pmr.message_id IS NULL
            ) AS first_unread_message_id
         FROM private_chats c
         JOIN users u ON u.id = IF(c.user_one_id = ?, c.user_two_id, c.user_one_id)
         LEFT JOIN private_messages lm ON lm.id = (
            SELECT pm.id
            FROM private_messages pm
            WHERE pm.chat_id = c.id
            ORDER BY pm.id DESC
            LIMIT 1
         )
         WHERE c.user_one_id = ? OR c.user_two_id = ?'
    );
    $privateStmt->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId]);
    $privateChats = $privateStmt->fetchAll();

    $groupStmt = $pdo->prepare(
        'SELECT
            g.id AS chat_id,
            "group" AS chat_type,
            0 AS partner_id,
            g.group_name AS title,
            g.avatar_path,
            gm.message_text AS last_message,
            gm.image_path AS last_image_path,
            gm.created_at AS last_time,
            IF(g.creator_user_id = ?, 1, 0) AS is_group_creator,
            (
                SELECT COUNT(*)
                FROM group_messages unread_gm
                LEFT JOIN group_message_reads gmr
                    ON gmr.message_id = unread_gm.id AND gmr.user_id = ?
                WHERE unread_gm.group_chat_id = g.id
                  AND unread_gm.sender_id <> ?
                  AND gmr.message_id IS NULL
            ) AS unread_count,
            (
                SELECT MIN(unread_gm.id)
                FROM group_messages unread_gm
                LEFT JOIN group_message_reads gmr
                    ON gmr.message_id = unread_gm.id AND gmr.user_id = ?
                WHERE unread_gm.group_chat_id = g.id
                  AND unread_gm.sender_id <> ?
                  AND gmr.message_id IS NULL
            ) AS first_unread_message_id
         FROM group_chat_members m
         JOIN group_chats g ON g.id = m.group_chat_id
         LEFT JOIN group_messages gm ON gm.id = (
            SELECT x.id
            FROM group_messages x
            WHERE x.group_chat_id = g.id
            ORDER BY x.id DESC
            LIMIT 1
         )
         WHERE m.user_id = ?'
    );
    $groupStmt->execute([$userId, $userId, $userId, $userId, $userId, $userId]);
    $groupChats = $groupStmt->fetchAll();

    $allChats = array_merge($privateChats, $groupChats);

    usort(
        $allChats,
        function (array $a, array $b): int {
            $timeA = $a['last_time'] ? strtotime((string) $a['last_time']) : 0;
            $timeB = $b['last_time'] ? strtotime((string) $b['last_time']) : 0;
            if ($timeA === $timeB) {
                return (int) $b['chat_id'] <=> (int) $a['chat_id'];
            }
            return $timeB <=> $timeA;
        }
    );

    foreach ($allChats as &$chat) {
        $chat['avatar_url'] = '';
        if ($chat['chat_type'] === 'private') {
            $chat['avatar_url'] = buildAvatarUrl((int) $chat['partner_id']);
        } elseif (!empty($chat['avatar_path'])) {
            $chat['avatar_url'] = buildGroupAvatarUrl((int) $chat['chat_id']);
        }
        $chat['has_last_image'] = !empty($chat['last_image_path']);
        $chat['unread_count'] = (int) $chat['unread_count'];
        $chat['first_unread_message_id'] = !empty($chat['first_unread_message_id']) ? (int) $chat['first_unread_message_id'] : 0;
    }
    unset($chat);

    return $allChats;
}

function getOrCreatePrivateChat(PDO $pdo, int $firstUserId, int $secondUserId): int
{
    $userOne = min($firstUserId, $secondUserId);
    $userTwo = max($firstUserId, $secondUserId);

    $select = $pdo->prepare('SELECT id FROM private_chats WHERE user_one_id = ? AND user_two_id = ?');
    $select->execute([$userOne, $userTwo]);
    $existing = $select->fetch();

    if ($existing) {
        return (int) $existing['id'];
    }

    $insert = $pdo->prepare('INSERT INTO private_chats (user_one_id, user_two_id) VALUES (?, ?)');
    $insert->execute([$userOne, $userTwo]);
    return (int) $pdo->lastInsertId();
}

function isUserInChat(PDO $pdo, int $userId, int $chatId): bool
{
    $stmt = $pdo->prepare(
        'SELECT id
         FROM private_chats
         WHERE id = ? AND (user_one_id = ? OR user_two_id = ?)'
    );
    $stmt->execute([$chatId, $userId, $userId]);
    return (bool) $stmt->fetch();
}

function isUserInGroupChat(PDO $pdo, int $userId, int $groupChatId): bool
{
    $stmt = $pdo->prepare(
        'SELECT id
         FROM group_chat_members
         WHERE group_chat_id = ? AND user_id = ?'
    );
    $stmt->execute([$groupChatId, $userId]);
    return (bool) $stmt->fetch();
}

function isGroupCreator(PDO $pdo, int $userId, int $groupChatId): bool
{
    $stmt = $pdo->prepare(
        'SELECT id
         FROM group_chats
         WHERE id = ? AND creator_user_id = ?'
    );
    $stmt->execute([$groupChatId, $userId]);
    return (bool) $stmt->fetch();
}

function getUserAvatarPath(PDO $pdo, int $userId): ?string
{
    $stmt = $pdo->prepare('SELECT avatar_path FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row || !$row['avatar_path']) {
        return null;
    }
    return (string) $row['avatar_path'];
}

function markPrivateMessagesRead(PDO $pdo, int $userId, array $messageIds): void
{
    if (!$messageIds) {
        return;
    }

    $values = [];
    $params = [];
    foreach ($messageIds as $messageId) {
        $values[] = '(?, ?)';
        $params[] = (int) $messageId;
        $params[] = $userId;
    }

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO private_message_reads (message_id, user_id) VALUES ' . implode(', ', $values)
    );
    $stmt->execute($params);
}

function markGroupMessagesRead(PDO $pdo, int $userId, array $messageIds): void
{
    if (!$messageIds) {
        return;
    }

    $values = [];
    $params = [];
    foreach ($messageIds as $messageId) {
        $values[] = '(?, ?)';
        $params[] = (int) $messageId;
        $params[] = $userId;
    }

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO group_message_reads (message_id, user_id) VALUES ' . implode(', ', $values)
    );
    $stmt->execute($params);
}
