<?php
require 'init.php';
require 'chat_utils.php';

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

$chatType = isset($_POST['chat_type']) ? trim((string) $_POST['chat_type']) : '';
$messageId = isset($_POST['message_id']) ? (int) $_POST['message_id'] : 0;
$currentUserId = (int) $_SESSION['user_id'];

if (!in_array($chatType, ['private', 'group'], true) || $messageId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'bad_request'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($chatType === 'private') {
        $stmt = $pdo->prepare('SELECT id, chat_id, sender_id FROM private_messages WHERE id = ? LIMIT 1');
        $stmt->execute([$messageId]);
        $message = $stmt->fetch();

        if (!$message) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'not_found'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ((int) $message['sender_id'] !== $currentUserId) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'forbidden'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $chatId = (int) $message['chat_id'];
        if (!isUserInChat($pdo, $currentUserId, $chatId)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'forbidden'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $pdo->beginTransaction();
        $delReads = $pdo->prepare('DELETE FROM private_message_reads WHERE message_id = ?');
        $delReads->execute([$messageId]);
        $delMsg = $pdo->prepare('DELETE FROM private_messages WHERE id = ? AND sender_id = ?');
        $delMsg->execute([$messageId, $currentUserId]);
        $pdo->commit();

        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, group_chat_id, sender_id FROM group_messages WHERE id = ? LIMIT 1');
    $stmt->execute([$messageId]);
    $message = $stmt->fetch();

    if (!$message) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'not_found'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ((int) $message['sender_id'] !== $currentUserId) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'forbidden'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $groupId = (int) $message['group_chat_id'];
    if (!isUserInGroupChat($pdo, $currentUserId, $groupId)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'forbidden'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $pdo->beginTransaction();
    $delReads = $pdo->prepare('DELETE FROM group_message_reads WHERE message_id = ?');
    $delReads->execute([$messageId]);
    $delMsg = $pdo->prepare('DELETE FROM group_messages WHERE id = ? AND sender_id = ?');
    $delMsg->execute([$messageId, $currentUserId]);
    $pdo->commit();

    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server_error'], JSON_UNESCAPED_UNICODE);
}

