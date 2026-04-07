<?php
require 'init.php';
require 'chat_utils.php';
require_once 'media_utils.php';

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

$chatId = isset($_POST['chat_id']) ? (int) $_POST['chat_id'] : 0;
$chatType = isset($_POST['chat_type']) ? trim((string) $_POST['chat_type']) : 'private';
$currentUserId = (int) $_SESSION['user_id'];
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
$replyToMessageId = isset($_POST['reply_to_message_id']) ? (int) $_POST['reply_to_message_id'] : 0;
$imageData = isset($_FILES['image']) ? storeUploadedImage($_FILES['image'], $chatType . '/' . $chatId . '/messages') : null;

if ($message === '' && !$imageData) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'empty_message'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!in_array($chatType, ['private', 'group'], true) || $chatId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'bad_chat'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($chatType === 'private' && !isUserInChat($pdo, $currentUserId, $chatId)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($chatType === 'group' && !isUserInGroupChat($pdo, $currentUserId, $chatId)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($message) > 1000) {
    $message = mb_substr($message, 0, 1000);
}

if ($chatType === 'private') {
    $replyToMessageId = $replyToMessageId > 0 ? $replyToMessageId : null;
    if ($replyToMessageId !== null) {
        $replyStmt = $pdo->prepare('SELECT id FROM private_messages WHERE id = ? AND chat_id = ?');
        $replyStmt->execute([$replyToMessageId, $chatId]);
        if (!$replyStmt->fetch()) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'bad_reply'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO private_messages (chat_id, sender_id, message_text, image_path, image_mime, image_original_name, reply_to_message_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $chatId,
        $currentUserId,
        $message !== '' ? $message : null,
        $imageData ? $imageData['relative_path'] : null,
        $imageData ? $imageData['mime_type'] : null,
        $imageData ? $imageData['original_name'] : null,
        $replyToMessageId
    ]);
} else {
    $replyToMessageId = $replyToMessageId > 0 ? $replyToMessageId : null;
    if ($replyToMessageId !== null) {
        $replyStmt = $pdo->prepare('SELECT id FROM group_messages WHERE id = ? AND group_chat_id = ?');
        $replyStmt->execute([$replyToMessageId, $chatId]);
        if (!$replyStmt->fetch()) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'bad_reply'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO group_messages (group_chat_id, sender_id, message_text, image_path, image_mime, image_original_name, reply_to_message_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $chatId,
        $currentUserId,
        $message !== '' ? $message : null,
        $imageData ? $imageData['relative_path'] : null,
        $imageData ? $imageData['mime_type'] : null,
        $imageData ? $imageData['original_name'] : null,
        $replyToMessageId
    ]);
}

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
