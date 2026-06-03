<?php
require __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../src/Services/AdminService.php';
require_once __DIR__ . '/../../lib/CryptoService.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

$adminId = (int) $_SESSION['user_id'];
AdminService::requireAdmin($pdo, $adminId);

$status = isset($_GET['status']) ? trim((string) $_GET['status']) : 'open';
if (!in_array($status, ['open', 'resolved_blocked', 'resolved_dismissed'], true)) {
    $status = 'open';
}

$stmt = $pdo->prepare(
    'SELECT
        r.id,
        r.chat_type,
        r.message_id,
        r.reported_user_id,
        r.reporter_user_id,
        r.reason_code,
        r.reason_text,
        r.status,
        r.created_at,
        ru.nickname AS reported_nickname,
        rep.nickname AS reporter_nickname
     FROM message_reports r
     JOIN users ru ON ru.id = r.reported_user_id
     JOIN users rep ON rep.id = r.reporter_user_id
     WHERE r.status = ?
     ORDER BY r.created_at DESC
     LIMIT 300'
);
$stmt->execute([$status]);
$reports = $stmt->fetchAll();

for ($i = 0; $i < count($reports); $i++) {
    $chatType = $reports[$i]['chat_type'];
    $messageId = (int) $reports[$i]['message_id'];
    if ($chatType === 'private') {
        $msgStmt = $pdo->prepare(
            'SELECT message_text, message_ciphertext, message_nonce, message_tag, message_key_version, chat_id
             FROM private_messages WHERE id = ? LIMIT 1'
        );
    } else {
        $msgStmt = $pdo->prepare(
            'SELECT message_text, message_ciphertext, message_nonce, message_tag, message_key_version, group_chat_id AS chat_id
             FROM group_messages WHERE id = ? LIMIT 1'
        );
    }
    $msgStmt->execute([$messageId]);
    $msg = $msgStmt->fetch();

    $text = '';
    if ($msg) {
        $text = CryptoService::decrypt(
            $msg['message_ciphertext'] ?? null,
            $msg['message_nonce'] ?? null,
            $msg['message_tag'] ?? null,
            $msg['message_key_version'] ?? null,
            [
                'chat_type' => $chatType,
                'chat_id' => (int) $msg['chat_id'],
            ]
        );
        if ($text === '') {
            $text = (string) ($msg['message_text'] ?? '');
        }
    }
    $reports[$i]['message_text'] = $text;
}

echo json_encode(['ok' => true, 'reports' => $reports], JSON_UNESCAPED_UNICODE);
