<?php
require 'init.php';
require 'chat_utils.php';
require_once 'media_utils.php';

$action = isset($_GET['action']) ? trim((string) $_GET['action']) : '';

if ($action === 'avatar') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        exit;
    }

    $userId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
    $defaultAvatarPath = __DIR__ . DIRECTORY_SEPARATOR . 'default_avatar.webp';

    if ($userId <= 0) {
        sendFileResponse($defaultAvatarPath, 'image/webp');
    }

    $avatarPath = getUserAvatarPath($pdo, $userId);
    if (!$avatarPath) {
        sendFileResponse($defaultAvatarPath, 'image/webp');
    }

    $fullPath = getStorageRootPath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $avatarPath);
    if (!is_file($fullPath)) {
        sendFileResponse($defaultAvatarPath, 'image/webp');
    }
    $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';
    sendFileResponse($fullPath, $mimeType);
}

if ($action === 'group_avatar') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        exit;
    }

    $groupId = isset($_GET['group_id']) ? (int) $_GET['group_id'] : 0;
    $currentUserId = (int) $_SESSION['user_id'];

    if ($groupId <= 0 || !isUserInGroupChat($pdo, $currentUserId, $groupId)) {
        http_response_code(403);
        exit;
    }

    $avatarPath = getGroupAvatarPath($pdo, $groupId);
    if (!$avatarPath) {
        http_response_code(404);
        exit;
    }

    $fullPath = getStorageRootPath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $avatarPath);
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit;
    }

    $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';
    sendFileResponse($fullPath, $mimeType);
}

if ($action === 'message') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        exit;
    }

    $chatType = isset($_GET['chat_type']) ? trim((string) $_GET['chat_type']) : '';
    $messageId = isset($_GET['message_id']) ? (int) $_GET['message_id'] : 0;
    $currentUserId = (int) $_SESSION['user_id'];

    if (!in_array($chatType, ['private', 'group'], true) || $messageId <= 0) {
        http_response_code(422);
        exit;
    }

    if ($chatType === 'private') {
        $stmt = $pdo->prepare('SELECT chat_id, image_path, image_mime FROM private_messages WHERE id = ? LIMIT 1');
        $stmt->execute([$messageId]);
        $message = $stmt->fetch();
        if (!$message || !$message['image_path'] || !isUserInChat($pdo, $currentUserId, (int) $message['chat_id'])) {
            http_response_code(403);
            exit;
        }
    } else {
        $stmt = $pdo->prepare('SELECT group_chat_id, image_path, image_mime FROM group_messages WHERE id = ? LIMIT 1');
        $stmt->execute([$messageId]);
        $message = $stmt->fetch();
        if (!$message || !$message['image_path'] || !isUserInGroupChat($pdo, $currentUserId, (int) $message['group_chat_id'])) {
            http_response_code(403);
            exit;
        }
    }

    $fullPath = getStorageRootPath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $message['image_path']);
    sendFileResponse($fullPath, (string) $message['image_mime']);
}

if ($action === 'attachment') {
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        exit;
    }

    $chatType = isset($_GET['chat_type']) ? trim((string) $_GET['chat_type']) : '';
    $attachmentId = isset($_GET['attachment_id']) ? (int) $_GET['attachment_id'] : 0;
    $currentUserId = (int) $_SESSION['user_id'];

    if (!in_array($chatType, ['private', 'group'], true) || $attachmentId <= 0) {
        http_response_code(422);
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT message_id, file_path, mime_type, original_name
         FROM message_attachments
         WHERE id = ? AND chat_type = ?
         LIMIT 1'
    );
    $stmt->execute([$attachmentId, $chatType]);
    $attachment = $stmt->fetch();
    if (!$attachment) {
        http_response_code(404);
        exit;
    }

    if ($chatType === 'private') {
        $msgStmt = $pdo->prepare('SELECT chat_id FROM private_messages WHERE id = ? LIMIT 1');
        $msgStmt->execute([(int) $attachment['message_id']]);
        $message = $msgStmt->fetch();
        if (!$message || !isUserInChat($pdo, $currentUserId, (int) $message['chat_id'])) {
            http_response_code(403);
            exit;
        }
    } else {
        $msgStmt = $pdo->prepare('SELECT group_chat_id FROM group_messages WHERE id = ? LIMIT 1');
        $msgStmt->execute([(int) $attachment['message_id']]);
        $message = $msgStmt->fetch();
        if (!$message || !isUserInGroupChat($pdo, $currentUserId, (int) $message['group_chat_id'])) {
            http_response_code(403);
            exit;
        }
    }

    $fullPath = getStorageRootPath() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $attachment['file_path']);
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit;
    }

    $filename = basename((string) $attachment['original_name']);
    header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
    sendFileResponse($fullPath, (string) $attachment['mime_type']);
}

http_response_code(404);
