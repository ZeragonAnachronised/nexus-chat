<?php
require 'init.php';
require 'chat_utils.php';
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
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$targetUserId = isset($_POST['target_user_id']) ? (int) $_POST['target_user_id'] : 0;
$currentUserId = (int) $_SESSION['user_id'];

ModerationService::ensureUserNotBlocked($pdo, $currentUserId);

if ($groupId <= 0 || !in_array($action, ['add', 'remove'], true) || $targetUserId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isGroupCreator($pdo, $currentUserId, $groupId)) {
    http_response_code(403);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$userStmt = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
$userStmt->execute([$targetUserId]);
if (!$userStmt->fetch()) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'user_not_found'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'add') {
    $existsStmt = $pdo->prepare('SELECT id FROM group_chat_members WHERE group_chat_id = ? AND user_id = ?');
    $existsStmt->execute([$groupId, $targetUserId]);
    if ($existsStmt->fetch()) {
        echo json_encode(['ok' => true, 'message' => 'Уже в группе'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $insert = $pdo->prepare('INSERT INTO group_chat_members (group_chat_id, user_id) VALUES (?, ?)');
    $insert->execute([$groupId, $targetUserId]);
    echo json_encode(['ok' => true, 'message' => 'Пользователь добавлен'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($targetUserId === $currentUserId) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'cannot_remove_creator'], JSON_UNESCAPED_UNICODE);
    exit;
}

$delete = $pdo->prepare('DELETE FROM group_chat_members WHERE group_chat_id = ? AND user_id = ?');
$delete->execute([$groupId, $targetUserId]);
echo json_encode(['ok' => true, 'message' => 'Пользователь удалён'], JSON_UNESCAPED_UNICODE);
