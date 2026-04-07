<?php
require 'init.php';
require 'chat_utils.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$chatType = isset($_GET['chat_type']) ? trim((string) $_GET['chat_type']) : '';
$messageId = isset($_GET['message_id']) ? (int) $_GET['message_id'] : 0;
$userId = (int) $_SESSION['user_id'];

if (!in_array($chatType, ['private', 'group'], true) || $messageId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($chatType === 'private') {
    $stmt = $pdo->prepare(
        'SELECT pm.chat_id
         FROM private_messages pm
         WHERE pm.id = ?
           AND pm.sender_id = ?'
    );
    $stmt->execute([$messageId, $userId]);
    $message = $stmt->fetch();

    if (!$message || !isUserInChat($pdo, $userId, (int) $message['chat_id'])) {
        http_response_code(403);
        echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $readersStmt = $pdo->prepare(
        'SELECT u.nickname
         FROM private_message_reads pmr
         JOIN users u ON u.id = pmr.user_id
         WHERE pmr.message_id = ?
         ORDER BY u.nickname ASC'
    );
    $readersStmt->execute([$messageId]);
    $readers = $readersStmt->fetchAll();
} else {
    $stmt = $pdo->prepare(
        'SELECT gm.group_chat_id
         FROM group_messages gm
         WHERE gm.id = ?
           AND gm.sender_id = ?'
    );
    $stmt->execute([$messageId, $userId]);
    $message = $stmt->fetch();

    if (!$message || !isUserInGroupChat($pdo, $userId, (int) $message['group_chat_id'])) {
        http_response_code(403);
        echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $readersStmt = $pdo->prepare(
        'SELECT u.nickname
         FROM group_message_reads gmr
         JOIN users u ON u.id = gmr.user_id
         WHERE gmr.message_id = ?
           AND gmr.user_id <> ?
         ORDER BY u.nickname ASC'
    );
    $readersStmt->execute([$messageId, $userId]);
    $readers = $readersStmt->fetchAll();
}

echo json_encode(['ok' => true, 'readers' => $readers], JSON_UNESCAPED_UNICODE);
