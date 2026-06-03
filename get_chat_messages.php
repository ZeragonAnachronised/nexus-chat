<?php
require 'init.php';
require 'chat_utils.php';
require_once 'media_utils.php';
require_once 'lib/CryptoService.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$chatId = isset($_GET['chat_id']) ? (int) $_GET['chat_id'] : 0;
$chatType = isset($_GET['chat_type']) ? trim((string) $_GET['chat_type']) : 'private';
$lastId = isset($_GET['last_id']) ? (int) $_GET['last_id'] : 0;
$currentUserId = (int) $_SESSION['user_id'];

if (!in_array($chatType, ['private', 'group'], true) || $chatId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($chatType === 'private' && !isUserInChat($pdo, $currentUserId, $chatId)) {
    http_response_code(403);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($chatType === 'group' && !isUserInGroupChat($pdo, $currentUserId, $chatId)) {
    http_response_code(403);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($chatType === 'private') {
    if ($lastId > 0) {
        $stmt = $pdo->prepare(
            'SELECT
                pm.id,
                pm.sender_id,
                pm.message_text,
                pm.message_ciphertext,
                pm.message_nonce,
                pm.message_tag,
                pm.message_key_version,
                pm.image_path,
                pm.created_at,
                pm.reply_to_message_id,
                u.nickname,
                EXISTS(
                    SELECT 1
                    FROM private_message_reads pmr
                    WHERE pmr.message_id = pm.id
                      AND pmr.user_id <> pm.sender_id
                ) AS is_read,
                parent.message_text AS parent_message_text,
                parent.message_ciphertext AS parent_message_ciphertext,
                parent.message_nonce AS parent_message_nonce,
                parent.message_tag AS parent_message_tag,
                parent.message_key_version AS parent_message_key_version,
                parent.image_path AS parent_image_path,
                parent_user.nickname AS parent_nickname
             FROM private_messages pm
             JOIN users u ON u.id = pm.sender_id
             LEFT JOIN private_messages parent ON parent.id = pm.reply_to_message_id
             LEFT JOIN users parent_user ON parent_user.id = parent.sender_id
             WHERE pm.chat_id = ? AND pm.id > ?
             ORDER BY pm.id ASC
             LIMIT 200'
        );
        $stmt->execute([$chatId, $lastId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT
                pm.id,
                pm.sender_id,
                pm.message_text,
                pm.message_ciphertext,
                pm.message_nonce,
                pm.message_tag,
                pm.message_key_version,
                pm.image_path,
                pm.created_at,
                pm.reply_to_message_id,
                u.nickname,
                EXISTS(
                    SELECT 1
                    FROM private_message_reads pmr
                    WHERE pmr.message_id = pm.id
                      AND pmr.user_id <> pm.sender_id
                ) AS is_read,
                parent.message_text AS parent_message_text,
                parent.message_ciphertext AS parent_message_ciphertext,
                parent.message_nonce AS parent_message_nonce,
                parent.message_tag AS parent_message_tag,
                parent.message_key_version AS parent_message_key_version,
                parent.image_path AS parent_image_path,
                parent_user.nickname AS parent_nickname
             FROM private_messages pm
             JOIN users u ON u.id = pm.sender_id
             LEFT JOIN private_messages parent ON parent.id = pm.reply_to_message_id
             LEFT JOIN users parent_user ON parent_user.id = parent.sender_id
             WHERE pm.chat_id = ?
             ORDER BY pm.id ASC'
        );
        $stmt->execute([$chatId]);
    }
    $messages = $stmt->fetchAll();
} else {
    if ($lastId > 0) {
        $stmt = $pdo->prepare(
            'SELECT
                pm.id,
                pm.sender_id,
                pm.message_text,
                pm.message_ciphertext,
                pm.message_nonce,
                pm.message_tag,
                pm.message_key_version,
                pm.image_path,
                pm.created_at,
                pm.reply_to_message_id,
                u.nickname,
                (
                    SELECT COUNT(*)
                    FROM group_message_reads gmr
                    WHERE gmr.message_id = pm.id
                      AND gmr.user_id <> pm.sender_id
                ) AS read_count,
                parent.message_text AS parent_message_text,
                parent.message_ciphertext AS parent_message_ciphertext,
                parent.message_nonce AS parent_message_nonce,
                parent.message_tag AS parent_message_tag,
                parent.message_key_version AS parent_message_key_version,
                parent.image_path AS parent_image_path,
                parent_user.nickname AS parent_nickname
             FROM group_messages pm
             JOIN users u ON u.id = pm.sender_id
             LEFT JOIN group_messages parent ON parent.id = pm.reply_to_message_id
             LEFT JOIN users parent_user ON parent_user.id = parent.sender_id
             WHERE pm.group_chat_id = ? AND pm.id > ?
             ORDER BY pm.id ASC
             LIMIT 200'
        );
        $stmt->execute([$chatId, $lastId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT
                pm.id,
                pm.sender_id,
                pm.message_text,
                pm.message_ciphertext,
                pm.message_nonce,
                pm.message_tag,
                pm.message_key_version,
                pm.image_path,
                pm.created_at,
                pm.reply_to_message_id,
                u.nickname,
                (
                    SELECT COUNT(*)
                    FROM group_message_reads gmr
                    WHERE gmr.message_id = pm.id
                      AND gmr.user_id <> pm.sender_id
                ) AS read_count,
                parent.message_text AS parent_message_text,
                parent.message_ciphertext AS parent_message_ciphertext,
                parent.message_nonce AS parent_message_nonce,
                parent.message_tag AS parent_message_tag,
                parent.message_key_version AS parent_message_key_version,
                parent.image_path AS parent_image_path,
                parent_user.nickname AS parent_nickname
             FROM group_messages pm
             JOIN users u ON u.id = pm.sender_id
             LEFT JOIN group_messages parent ON parent.id = pm.reply_to_message_id
             LEFT JOIN users parent_user ON parent_user.id = parent.sender_id
             WHERE pm.group_chat_id = ?
             ORDER BY pm.id ASC'
        );
        $stmt->execute([$chatId]);
    }
    $messages = $stmt->fetchAll();
}

$attachmentStmt = $pdo->prepare(
    'SELECT id, kind, mime_type, original_name
     FROM message_attachments
     WHERE chat_type = ? AND message_id = ?
     ORDER BY id ASC'
);

foreach ($messages as &$message) {
    $legacyMessageText = isset($message['message_text']) ? (string) $message['message_text'] : '';
    $decryptedMessage = CryptoService::decrypt(
        $message['message_ciphertext'] ?? null,
        $message['message_nonce'] ?? null,
        $message['message_tag'] ?? null,
        $message['message_key_version'] ?? null,
        [
            'chat_type' => $chatType,
            'chat_id' => $chatId,
        ]
    );
    $message['message_text'] = $decryptedMessage !== '' ? $decryptedMessage : $legacyMessageText;

    $legacyParentText = isset($message['parent_message_text']) ? (string) $message['parent_message_text'] : '';
    $decryptedParent = CryptoService::decrypt(
        $message['parent_message_ciphertext'] ?? null,
        $message['parent_message_nonce'] ?? null,
        $message['parent_message_tag'] ?? null,
        $message['parent_message_key_version'] ?? null,
        [
            'chat_type' => $chatType,
            'chat_id' => $chatId,
        ]
    );
    $message['parent_message_text'] = $decryptedParent !== '' ? $decryptedParent : $legacyParentText;

    $message['avatar_url'] = buildAvatarUrl((int) $message['sender_id']);
    $message['image_url'] = !empty($message['image_path']) ? buildMessageImageUrl($chatType, (int) $message['id']) : null;
    $attachmentStmt->execute([$chatType, (int) $message['id']]);
    $attachments = $attachmentStmt->fetchAll();
    for ($i = 0; $i < count($attachments); $i++) {
        $attachments[$i]['id'] = (int) $attachments[$i]['id'];
        $attachments[$i]['download_url'] = 'media.php?action=attachment&chat_type=' . urlencode($chatType) . '&attachment_id=' . $attachments[$i]['id'];
    }
    $message['attachments'] = $attachments;

    if (!$message['image_url']) {
        for ($i = 0; $i < count($attachments); $i++) {
            if ($attachments[$i]['kind'] === 'image') {
                $message['image_url'] = $attachments[$i]['download_url'];
                break;
            }
        }
    }
    $message['reply_to_message_id'] = $message['reply_to_message_id'] ? (int) $message['reply_to_message_id'] : null;
    $message['parent_has_image'] = !empty($message['parent_image_path']);
    $message['is_read'] = !empty($message['is_read']);
    $message['read_count'] = isset($message['read_count']) ? (int) $message['read_count'] : 0;
}
unset($message);

echo json_encode(['ok' => true, 'messages' => $messages], JSON_UNESCAPED_UNICODE);
