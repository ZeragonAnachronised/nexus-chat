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

$targetUserId = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
$currentUserId = (int) $_SESSION['user_id'];

ModerationService::ensureUserNotBlocked($pdo, $currentUserId);

if ($targetUserId <= 0 || $targetUserId === $currentUserId) {
    http_response_code(422);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$userCheck = $pdo->prepare('SELECT id, nickname, user_tag FROM users WHERE id = ? LIMIT 1');
$userCheck->execute([$targetUserId]);
$targetUser = $userCheck->fetch();

if (!$targetUser) {
    http_response_code(404);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$chatId = getOrCreatePrivateChat($pdo, $currentUserId, $targetUserId);

echo json_encode(
    [
        'ok' => true,
        'chat_id' => $chatId,
        'chat_type' => 'private',
        'title' => $targetUser['nickname'],
        'avatar_url' => buildAvatarUrl((int) $targetUser['id']),
        'partner' => $targetUser
    ],
    JSON_UNESCAPED_UNICODE
);
