<?php
require 'init.php';
require 'chat_utils.php';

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

$chatId = isset($_POST['chat_id']) ? (int) $_POST['chat_id'] : 0;
$chatType = isset($_POST['chat_type']) ? trim((string) $_POST['chat_type']) : '';
$messageIds = isset($_POST['message_ids']) && is_array($_POST['message_ids']) ? $_POST['message_ids'] : [];
$userId = (int) $_SESSION['user_id'];

if ($chatId <= 0 || !in_array($chatType, ['private', 'group'], true)) {
    http_response_code(422);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$messageIds = array_values(array_unique(array_filter(array_map('intval', $messageIds))));
if (!$messageIds) {
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($chatType === 'private') {
    if (!isUserInChat($pdo, $userId, $chatId)) {
        http_response_code(403);
        echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $placeholders = implode(', ', array_fill(0, count($messageIds), '?'));
    $stmt = $pdo->prepare(
        'SELECT id
         FROM private_messages
         WHERE chat_id = ?
           AND sender_id <> ?
           AND id IN (' . $placeholders . ')'
    );
    $stmt->execute(array_merge([$chatId, $userId], $messageIds));
    $allowedIds = array_map('intval', array_column($stmt->fetchAll(), 'id'));
    markPrivateMessagesRead($pdo, $userId, $allowedIds);
} else {
    if (!isUserInGroupChat($pdo, $userId, $chatId)) {
        http_response_code(403);
        echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $placeholders = implode(', ', array_fill(0, count($messageIds), '?'));
    $stmt = $pdo->prepare(
        'SELECT id
         FROM group_messages
         WHERE group_chat_id = ?
           AND sender_id <> ?
           AND id IN (' . $placeholders . ')'
    );
    $stmt->execute(array_merge([$chatId, $userId], $messageIds));
    $allowedIds = array_map('intval', array_column($stmt->fetchAll(), 'id'));
    markGroupMessagesRead($pdo, $userId, $allowedIds);
}

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
