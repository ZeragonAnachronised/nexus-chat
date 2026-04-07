<?php
require 'init.php';
require_once 'media_utils.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT DISTINCT
        u.id,
        u.nickname
     FROM private_chats c
     JOIN users u ON u.id = IF(c.user_one_id = ?, c.user_two_id, c.user_one_id)
     WHERE c.user_one_id = ? OR c.user_two_id = ?
     ORDER BY u.nickname ASC'
);
$stmt->execute([$userId, $userId, $userId]);
$contacts = $stmt->fetchAll();

foreach ($contacts as &$contact) {
    $contact['avatar_url'] = buildAvatarUrl((int) $contact['id']);
}
unset($contact);

echo json_encode(['ok' => true, 'contacts' => $contacts], JSON_UNESCAPED_UNICODE);
