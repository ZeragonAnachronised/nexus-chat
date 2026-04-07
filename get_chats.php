<?php
require 'init.php';
require 'chat_utils.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$chats = getUserChats($pdo, (int) $_SESSION['user_id']);
echo json_encode(['ok' => true, 'chats' => $chats], JSON_UNESCAPED_UNICODE);
