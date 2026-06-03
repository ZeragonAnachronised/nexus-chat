<?php
require 'init.php';
require 'chat_utils.php';
require_once 'media_utils.php';
require_once 'src/Services/ModerationService.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$groupId = isset($_POST['group_id']) ? (int) $_POST['group_id'] : 0;
$userId = (int) $_SESSION['user_id'];
$groupName = isset($_POST['group_name']) ? trim((string) $_POST['group_name']) : '';
$groupAvatarUpload = isset($_FILES['group_avatar']) ? $_FILES['group_avatar'] : null;

ModerationService::ensureUserNotBlocked($pdo, $userId);

if ($groupId <= 0 || !isGroupCreator($pdo, $userId, $groupId)) {
    http_response_code(403);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$fields = [];
$params = [];

if ($groupName !== '') {
    if (mb_strlen($groupName) > 80) {
        $groupName = mb_substr($groupName, 0, 80);
    }
    $fields[] = 'group_name = ?';
    $params[] = $groupName;
}

$avatarData = null;
if ($groupAvatarUpload) {
    $avatarData = storeUploadedImage($groupAvatarUpload, 'groups/group_' . $groupId . '/avatar');
    if ($avatarData) {
        $fields[] = 'avatar_path = ?';
        $params[] = $avatarData['relative_path'];
    }
}

if ($fields) {
    $params[] = $groupId;
    $stmt = $pdo->prepare('UPDATE group_chats SET ' . implode(', ', $fields) . ' WHERE id = ?');
    $stmt->execute($params);
}

$groupStmt = $pdo->prepare('SELECT group_name, avatar_path FROM group_chats WHERE id = ?');
$groupStmt->execute([$groupId]);
$group = $groupStmt->fetch();

echo json_encode([
    'ok' => true,
    'title' => $group ? (string) $group['group_name'] : '',
    'avatar_url' => $group && !empty($group['avatar_path']) ? buildGroupAvatarUrl($groupId) : ''
], JSON_UNESCAPED_UNICODE);
