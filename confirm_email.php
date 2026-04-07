<?php
require 'init.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pendingEmail = isset($_SESSION['pending_email']) ? (string) $_SESSION['pending_email'] : '';
$pendingUntil = isset($_SESSION['pending_email_expires_at']) ? (int) $_SESSION['pending_email_expires_at'] : 0;
$message = isset($_GET['m']) ? (string) $_GET['m'] : '';

$isExpired = $pendingUntil > 0 && time() > $pendingUntil;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Подтверждение почты</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page auth-page-wrap">
        <div class="profile-card auth-card">
            <h1 class="title profile-title">Подтверждение почты</h1>

            <?php if ($message === 'sent'): ?>
                <p class="ok">Код отправлен на почту.</p>
            <?php elseif ($message === 'mail_fail'): ?>
                <p class="error">Не удалось отправить письмо. Проверь настройки отправки почты на сервере.</p>
                <p class="modal-hint">Для локальной разработки письмо сохранено в <code>email_outbox/last_email.txt</code>.</p>
            <?php elseif ($message === 'bad_code'): ?>
                <p class="error">Неверный код. Попробуй ещё раз.</p>
            <?php elseif ($message === 'expired'): ?>
                <p class="error">Код истёк. Запроси новый.</p>
            <?php endif; ?>

            <div class="profile-view-row">
                <div class="profile-view-label">Почта для подтверждения</div>
                <div class="profile-view-value"><?= htmlspecialchars($pendingEmail !== '' ? $pendingEmail : 'Не задана', ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <p class="modal-hint">
                В письме будет 6-значный код. Введи его ниже. Если письмо не приходит, проверь спам или настрой отправку почты.
            </p>

            <form method="post" action="verify_email.php" class="auth-form">
                <label>Код подтверждения</label>
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
                <button type="submit">Подтвердить</button>
            </form>

            <?php if ($isExpired): ?>
                <div class="profile-actions">
                    <a href="verify_email.php?action=resend" class="secondary-link">Отправить новый код</a>
                    <a href="logout.php" class="secondary-link">Выйти из профиля</a>
                </div>
            <?php else: ?>
                <div class="profile-actions">
                    <a href="verify_email.php?action=resend" class="secondary-link">Отправить код ещё раз</a>
                    <a href="logout.php" class="secondary-link">Выйти из профиля</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

