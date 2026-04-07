<?php
require 'init.php';
require_once 'email_utils.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'resend') {
    if (empty($_SESSION['pending_email'])) {
        header('Location: profile.php');
        exit;
    }

    $email = (string) $_SESSION['pending_email'];
    $code = generateEmailCode();
    $_SESSION['pending_email_code_hash'] = password_hash($code, PASSWORD_DEFAULT);
    $_SESSION['pending_email_expires_at'] = time() + 10 * 60;

    $subject = 'Код подтверждения';
    $body = "Ваш код подтверждения: {$code}\n\nЕсли это были не вы — просто проигнорируйте письмо.";
    $sent = sendEmail($email, $subject, $body);

    header('Location: confirm_email.php?m=' . ($sent ? 'sent' : 'mail_fail'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: confirm_email.php');
    exit;
}

$code = isset($_POST['code']) ? trim((string) $_POST['code']) : '';
$code = preg_replace('/\s+/', '', $code);

if (!preg_match('/^\d{6}$/', $code)) {
    header('Location: confirm_email.php?m=bad_code');
    exit;
}

$expiresAt = isset($_SESSION['pending_email_expires_at']) ? (int) $_SESSION['pending_email_expires_at'] : 0;
if ($expiresAt > 0 && time() > $expiresAt) {
    header('Location: confirm_email.php?m=expired');
    exit;
}

$hash = isset($_SESSION['pending_email_code_hash']) ? (string) $_SESSION['pending_email_code_hash'] : '';
if ($hash === '' || !password_verify($code, $hash)) {
    header('Location: confirm_email.php?m=bad_code');
    exit;
}

$_SESSION['email_verified'] = true;
unset($_SESSION['pending_email_code_hash'], $_SESSION['pending_email_expires_at']);

// If this confirmation was triggered by registration, nothing else to do.
header('Location: index.php');
exit;

