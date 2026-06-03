<?php
require 'init.php';
require_once 'media_utils.php';
require_once 'src/Services/ModerationService.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$groupName = isset($_POST['group_name']) ? trim($_POST['group_name']) : '';
$invitedUserIds = isset($_POST['invited_user_ids']) && is_array($_POST['invited_user_ids']) ? $_POST['invited_user_ids'] : [];
$creatorId = (int) $_SESSION['user_id'];
$groupAvatarUpload = isset($_FILES['group_avatar']) ? $_FILES['group_avatar'] : null;

ModerationService::ensureUserNotBlocked($pdo, $creatorId);

if (mb_strlen($groupName) < 2) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'bad_name'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($groupName) > 80) {
    $groupName = mb_substr($groupName, 0, 80);
}

$cleanUserIds = [];
foreach ($invitedUserIds as $invitedUserId) {
    $userId = (int) $invitedUserId;
    if ($userId <= 0 || $userId === $creatorId) {
        continue;
    }
    if (!in_array($userId, $cleanUserIds, true)) {
        $cleanUserIds[] = $userId;
    }
}

if (count($cleanUserIds) < 2) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'need_two_users'], JSON_UNESCAPED_UNICODE);
    exit;
}

$placeholders = implode(',', array_fill(0, count($cleanUserIds), '?'));
$findUsers = $pdo->prepare("SELECT id FROM users WHERE id IN ($placeholders)");
$findUsers->execute($cleanUserIds);
$rows = $findUsers->fetchAll();

if (count($rows) < 2) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'need_two_users'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo->beginTransaction();

try {
    $insertGroup = $pdo->prepare('INSERT INTO group_chats (group_name, creator_user_id, avatar_path) VALUES (?, ?, NULL)');
    $insertGroup->execute([$groupName, $creatorId]);
    $groupId = (int) $pdo->lastInsertId();

    if ($groupAvatarUpload) {
        $avatarData = storeUploadedImage($groupAvatarUpload, 'groups/group_' . $groupId . '/avatar');
        if ($avatarData) {
            $updateGroup = $pdo->prepare('UPDATE group_chats SET avatar_path = ? WHERE id = ?');
            $updateGroup->execute([$avatarData['relative_path'], $groupId]);
        }
    }

    $insertMember = $pdo->prepare('INSERT INTO group_chat_members (group_chat_id, user_id) VALUES (?, ?)');
    $insertMember->execute([$groupId, $creatorId]);

    foreach ($rows as $row) {
        $userId = (int) $row['id'];
        if ($userId === $creatorId) {
            continue;
        }
        $insertMember->execute([$groupId, $userId]);
    }

    $pdo->commit();

    echo json_encode(
        [
            'ok' => true,
            'chat_id' => $groupId,
            'chat_type' => 'group',
            'title' => $groupName,
            'avatar_url' => isset($avatarData) && $avatarData ? buildGroupAvatarUrl($groupId) : ''
        ],
        JSON_UNESCAPED_UNICODE
    );
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server_error'], JSON_UNESCAPED_UNICODE);
}
