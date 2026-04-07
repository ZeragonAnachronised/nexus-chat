<?php
require 'init.php';
require_once 'media_utils.php';
require_once 'email_utils.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$nickname = isset($_POST['nickname']) ? trim($_POST['nickname']) : '';
$userTag = isset($_POST['user_tag']) ? trim($_POST['user_tag']) : '';
$email = isset($_POST['email']) ? normalizeEmail((string) $_POST['email']) : '';
$statusText = isset($_POST['status_text']) ? trim($_POST['status_text']) : '';
$themePreference = isset($_POST['theme_preference']) ? trim((string) $_POST['theme_preference']) : 'light';
$avatarUpload = isset($_FILES['avatar']) ? storeUploadedImage($_FILES['avatar'], 'avatars/user_' . $userId) : null;

if (mb_strlen($nickname) < 2 || mb_strlen($userTag) < 3) {
    header('Location: profile.php?profile=short');
    exit;
}

if (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $userTag)) {
    header('Location: profile.php?profile=tag_format');
    exit;
}

if ($email === '' || mb_strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: profile.php?profile=email_format');
    exit;
}

if (mb_strlen($statusText) > 255) {
    $statusText = mb_substr($statusText, 0, 255);
}

if (!in_array($themePreference, ['light', 'dark'], true)) {
    $themePreference = 'light';
}

$tagCheck = $pdo->prepare('SELECT id FROM users WHERE user_tag = ? AND id <> ?');
$tagCheck->execute([$userTag, $userId]);
if ($tagCheck->fetch()) {
    header('Location: profile.php?profile=tag_exists');
    exit;
}

$emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
$emailCheck->execute([$email, $userId]);
if ($emailCheck->fetch()) {
    header('Location: profile.php?profile=email_exists');
    exit;
}

$update = $pdo->prepare(
    'UPDATE users
     SET nickname = ?, user_tag = ?, email = ?, status_text = ?, username = ?, avatar_path = COALESCE(?, avatar_path), theme_preference = ?
     WHERE id = ?'
);
$update->execute([
    $nickname,
    $userTag,
    $email,
    $statusText,
    $userTag,
    $avatarUpload ? $avatarUpload['relative_path'] : null,
    $themePreference,
    $userId
]);

header('Location: profile.php?profile=ok');
exit;
