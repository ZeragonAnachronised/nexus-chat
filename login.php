<?php
require 'init.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$authError = isset($_GET['auth_error']) ? $_GET['auth_error'] : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page auth-page-wrap">
        <div class="profile-card auth-card">
            <h1 class="title profile-title">Авторизация</h1>
            <?php if ($authError === 'login'): ?>
                <p class="error">Неверные данные для входа</p>
            <?php elseif ($authError === 'short'): ?>
                <p class="error">Слишком короткие данные</p>
            <?php endif; ?>

            <form method="post" action="auth.php" class="auth-form">
                <input type="hidden" name="action" value="login">
                <label>Email или тег</label>
                <input type="text" name="identifier" maxlength="191" required>
                <label>Пароль</label>
                <input type="password" name="password" maxlength="64" required>
                <button type="submit">Войти</button>
            </form>

            <div class="profile-actions">
                <a href="index.php" class="secondary-link">На главную</a>
                <a href="register.php" class="secondary-link">К регистрации</a>
            </div>
        </div>
    </div>
</body>
</html>
