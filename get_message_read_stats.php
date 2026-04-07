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
    echo json_encode(['ok' => true, 'stats' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$placeholders = implode(', ', array_fill(0, count($messageIds), '?'));

if ($chatType === 'private') {
    if (!isUserInChat($pdo, $userId, $chatId)) {
        http_response_code(403);
        echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT
            pm.id,
            EXISTS(
                SELECT 1
                FROM private_message_reads pmr
                WHERE pmr.message_id = pm.id
                  AND pmr.user_id <> pm.sender_id
            ) AS is_read
         FROM private_messages pm
         WHERE pm.chat_id = ?
           AND pm.sender_id = ?
           AND pm.id IN (' . $placeholders . ')'
    );
    $stmt->execute(array_merge([$chatId, $userId], $messageIds));
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['is_read'] = (bool) $row['is_read'];
    }
    unset($row);
} else {
    if (!isUserInGroupChat($pdo, $userId, $chatId)) {
        http_response_code(403);
        echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT
            gm.id,
            (
                SELECT COUNT(*)
                FROM group_message_reads gmr
                WHERE gmr.message_id = gm.id
                  AND gmr.user_id <> gm.sender_id
            ) AS read_count
         FROM group_messages gm
         WHERE gm.group_chat_id = ?
           AND gm.sender_id = ?
           AND gm.id IN (' . $placeholders . ')'
    );
    $stmt->execute(array_merge([$chatId, $userId], $messageIds));
    $rows = $stmt->fetchAll();

    foreach ($rows as &$row) {
        $row['read_count'] = (int) $row['read_count'];
    }
    unset($row);
}

echo json_encode(['ok' => true, 'stats' => $rows], JSON_UNESCAPED_UNICODE);
