<?php
require 'init.php';
require 'chat_utils.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$targetUserId = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
$currentUserId = (int) $_SESSION['user_id'];

if ($targetUserId <= 0 || $targetUserId === $currentUserId) {
    header('Location: index.php');
    exit;
}

$userCheck = $pdo->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
$userCheck->execute([$targetUserId]);

if (!$userCheck->fetch()) {
    header('Location: index.php');
    exit;
}

$chatId = getOrCreatePrivateChat($pdo, $currentUserId, $targetUserId);
header('Location: index.php?chat_id=' . $chatId . '&chat_type=private');
exit;
