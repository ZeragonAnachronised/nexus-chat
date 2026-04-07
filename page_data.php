<?php
require 'init.php';
require 'chat_utils.php';

$authError = isset($_GET['auth_error']) ? $_GET['auth_error'] : '';
$profileMessage = isset($_GET['profile']) ? $_GET['profile'] : '';
$isAuthorized = isset($_SESSION['user_id']);
$currentUser = null;
$chatList = [];
$initialChatId = 0;
$initialChatType = 'private';
$themeClass = '';

if ($isAuthorized) {
    $currentUser = getCurrentUser($pdo, (int) $_SESSION['user_id']);

    if (!$currentUser) {
        $_SESSION = [];
        session_destroy();
        $isAuthorized = false;
    } else {
        if (!array_key_exists('email_verified', $_SESSION)) {
            // Existing users: treat as already verified (feature introduced later).
            $_SESSION['email_verified'] = true;
        }

        $themeClass = $currentUser['theme_preference'] === 'dark' ? 'theme-dark' : '';
        $chatList = getUserChats($pdo, (int) $_SESSION['user_id']);
        $requestedChatId = isset($_GET['chat_id']) ? (int) $_GET['chat_id'] : 0;
        $requestedChatType = isset($_GET['chat_type']) ? trim((string) $_GET['chat_type']) : '';
        if ($requestedChatType === 'group') {
            $initialChatType = 'group';
        }

        if ($requestedChatId > 0) {
            foreach ($chatList as $chat) {
                if ((int) $chat['chat_id'] === $requestedChatId && $chat['chat_type'] === $initialChatType) {
                    $initialChatId = $requestedChatId;
                    break;
                }
            }
        }
    }
}
