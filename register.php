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
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page auth-page-wrap">
        <div class="profile-card auth-card">
            <h1 class="title profile-title">Регистрация</h1>
            <?php if ($authError === 'tag_exists'): ?>
                <p class="error">Тег уже занят</p>
            <?php elseif ($authError === 'email_exists'): ?>
                <p class="error">Email уже занят</p>
            <?php elseif ($authError === 'short'): ?>
                <p class="error">Заполни поля корректно</p>
            <?php elseif ($authError === 'tag_format'): ?>
                <p class="error">Тег: латиница, цифры, нижнее подчёркивание</p>
            <?php elseif ($authError === 'email_format'): ?>
                <p class="error">Неверный формат email</p>
            <?php endif; ?>

            <form method="post" action="auth.php" class="auth-form">
                <input type="hidden" name="action" value="register">
                <label>Никнейм</label>
                <input type="text" name="nickname" maxlength="50" required>
                <label>Тег</label>
                <input type="text" name="user_tag" maxlength="32" required>
                <label>Email</label>
                <input type="email" name="email" maxlength="191" required>
                <label>Пароль</label>
                <input type="password" name="password" maxlength="64" required>
                <button type="submit">Зарегистрироваться</button>
            </form>

            <div class="profile-actions">
                <a href="index.php" class="secondary-link">На главную</a>
                <a href="login.php" class="secondary-link">К авторизации</a>
            </div>
        </div>
    </div>
</body>
</html>
