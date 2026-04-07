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

$groupId = isset($_POST['group_id']) ? (int) $_POST['group_id'] : 0;
$userId = (int) $_SESSION['user_id'];

if ($groupId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isGroupCreator($pdo, $userId, $groupId)) {
    http_response_code(403);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo->beginTransaction();

try {
    $deleteReads = $pdo->prepare(
        'DELETE gmr
         FROM group_message_reads gmr
         JOIN group_messages gm ON gm.id = gmr.message_id
         WHERE gm.group_chat_id = ?'
    );
    $deleteReads->execute([$groupId]);

    $deleteMessages = $pdo->prepare('DELETE FROM group_messages WHERE group_chat_id = ?');
    $deleteMessages->execute([$groupId]);

    $deleteMembers = $pdo->prepare('DELETE FROM group_chat_members WHERE group_chat_id = ?');
    $deleteMembers->execute([$groupId]);

    $deleteGroup = $pdo->prepare('DELETE FROM group_chats WHERE id = ?');
    $deleteGroup->execute([$groupId]);

    $pdo->commit();
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
}
