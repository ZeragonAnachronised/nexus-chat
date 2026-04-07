<?php
require 'init.php';
require_once 'email_utils.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : '';
$nickname = isset($_POST['nickname']) ? trim($_POST['nickname']) : '';
$userTag = isset($_POST['user_tag']) ? trim($_POST['user_tag']) : '';
$email = isset($_POST['email']) ? normalizeEmail((string) $_POST['email']) : '';
$identifier = isset($_POST['identifier']) ? trim($_POST['identifier']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if ($action === 'register') {
    if (mb_strlen($nickname) < 2 || mb_strlen($password) < 3 || mb_strlen($userTag) < 3) {
        header('Location: register.php?auth_error=short');
        exit;
    }

    if (!preg_match('/^[a-zA-Z0-9_]{3,32}$/', $userTag)) {
        header('Location: register.php?auth_error=tag_format');
        exit;
    }

    if ($email === '' || mb_strlen($email) > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header('Location: register.php?auth_error=email_format');
        exit;
    }

    $tagCheck = $pdo->prepare('SELECT id FROM users WHERE user_tag = ?');
    $tagCheck->execute([$userTag]);
    if ($tagCheck->fetch()) {
        header('Location: register.php?auth_error=tag_exists');
        exit;
    }

    $emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $emailCheck->execute([$email]);
    if ($emailCheck->fetch()) {
        header('Location: register.php?auth_error=email_exists');
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        'INSERT INTO users (username, password_hash, nickname, user_tag, email, status_text, avatar_path, theme_preference)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([$userTag, $hash, $nickname, $userTag, $email, '', null, 'light']);

    $_SESSION['user_id'] = (int) $pdo->lastInsertId();
    $_SESSION['email_verified'] = false;
    $_SESSION['pending_email'] = $email;

    $code = generateEmailCode();
    $_SESSION['pending_email_code_hash'] = password_hash($code, PASSWORD_DEFAULT);
    $_SESSION['pending_email_expires_at'] = time() + 10 * 60;

    $subject = 'Код подтверждения';
    $body = "Ваш код подтверждения: {$code}\n\nЕсли это были не вы — просто проигнорируйте письмо.";
    $sent = sendEmail($email, $subject, $body);

    header('Location: confirm_email.php?m=' . ($sent ? 'sent' : 'mail_fail'));
    exit;
}

if ($action === 'login') {
    if (mb_strlen($identifier) < 3 || mb_strlen($password) < 3) {
        header('Location: login.php?auth_error=short');
        exit;
    }

    $select = $pdo->prepare(
        'SELECT id, password_hash
         FROM users
         WHERE email = ? OR user_tag = ?
         LIMIT 1'
    );
    $select->execute([$identifier, $identifier]);
    $user = $select->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        header('Location: login.php?auth_error=login');
        exit;
    }

    $_SESSION['user_id'] = (int) $user['id'];
    header('Location: index.php');
    exit;
}

header('Location: index.php');
