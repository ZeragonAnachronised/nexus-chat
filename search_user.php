<?php
require 'init.php';
require_once 'media_utils.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$tag = isset($_GET['tag']) ? trim($_GET['tag']) : '';

if ($tag === '') {
    echo json_encode(['ok' => true, 'user' => null], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, nickname, user_tag, status_text
     FROM users
     WHERE user_tag = ? AND id <> ?
     LIMIT 1'
);
$stmt->execute([$tag, (int) $_SESSION['user_id']]);
$user = $stmt->fetch();

if ($user) {
    $user['avatar_url'] = buildAvatarUrl((int) $user['id']);
}

echo json_encode(['ok' => true, 'user' => $user ?: null], JSON_UNESCAPED_UNICODE);
