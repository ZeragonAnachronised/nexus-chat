<?php
require 'init.php';
require 'chat_utils.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['email_verified'])) {
    header('Location: confirm_email.php');
    exit;
}

$currentUser = getCurrentUser($pdo, (int) $_SESSION['user_id']);

if (!$currentUser) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

$profileMessage = isset($_GET['profile']) ? $_GET['profile'] : '';
$themeClass = $currentUser['theme_preference'] === 'dark' ? 'theme-dark' : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мой профиль</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="<?= htmlspecialchars($themeClass, ENT_QUOTES, 'UTF-8') ?>">
    <div class="page profile-page-wide">
        <div class="profile-card own-profile-card">
            <div class="top-bar profile-top-bar">
                <div class="top-user">
                    <img class="current-user-avatar profile-page-avatar" src="<?= htmlspecialchars($currentUser['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                    <span><?= htmlspecialchars($currentUser['nickname'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="tag">@<?= htmlspecialchars($currentUser['user_tag'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="top-actions">
                    <a class="top-link" href="index.php">К чатам</a>
                </div>
            </div>

            <h1 class="title profile-title">Мой профиль</h1>

            <?php if ($profileMessage === 'ok'): ?>
                <p class="ok">Профиль обновлён</p>
            <?php elseif ($profileMessage === 'tag_exists'): ?>
                <p class="error">Тег уже используется</p>
            <?php elseif ($profileMessage === 'email_exists'): ?>
                <p class="error">Email уже используется</p>
            <?php elseif ($profileMessage === 'tag_format'): ?>
                <p class="error">Неверный формат тега</p>
            <?php elseif ($profileMessage === 'email_format'): ?>
                <p class="error">Неверный email</p>
            <?php elseif ($profileMessage === 'short'): ?>
                <p class="error">Заполни поля корректно</p>
            <?php endif; ?>

            <div class="own-profile-layout">
                <div class="profile-info-card">
                    <div class="profile-avatar-section">
                        <img id="profileAvatarPreview" class="profile-large-avatar" src="<?= htmlspecialchars($currentUser['avatar_url'], ENT_QUOTES, 'UTF-8') ?>" alt="">
                    </div>
                    <h2>Информация</h2>
                    <div class="profile-view-row">
                        <div class="profile-view-label">Никнейм</div>
                        <div class="profile-view-value"><?= htmlspecialchars($currentUser['nickname'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="profile-view-row">
                        <div class="profile-view-label">Тег</div>
                        <div class="profile-view-value">@<?= htmlspecialchars($currentUser['user_tag'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="profile-view-row">
                        <div class="profile-view-label">Email</div>
                        <div class="profile-view-value"><?= htmlspecialchars($currentUser['email'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="profile-view-row">
                        <div class="profile-view-label">Статус</div>
                        <div class="profile-view-value">
                            <?= trim((string) $currentUser['status_text']) !== '' ? htmlspecialchars($currentUser['status_text'], ENT_QUOTES, 'UTF-8') : 'Не указан' ?>
                        </div>
                    </div>
                </div>

                <div class="profile-form-card">
                    <h2>Редактирование</h2>
                    <form method="post" action="profile_update.php" class="profile-form" enctype="multipart/form-data">
                        <label>Фото профиля</label>
                        <input type="file" id="profileAvatarInput" name="avatar" class="hidden" accept="image/png,image/jpeg,image/webp,image/gif">
                        <button type="button" id="profileAvatarButton" class="avatar-upload-button">Выбрать аватар</button>
                        <div id="profileAvatarFilename" class="avatar-upload-name"></div>
                        <label>Никнейм</label>
                        <input type="text" name="nickname" maxlength="50" value="<?= htmlspecialchars($currentUser['nickname'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <label>Тег</label>
                        <input type="text" name="user_tag" maxlength="32" value="<?= htmlspecialchars($currentUser['user_tag'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <label>Email</label>
                        <input type="email" name="email" maxlength="191" value="<?= htmlspecialchars($currentUser['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <label>Статус</label>
                        <input type="text" name="status_text" maxlength="255" value="<?= htmlspecialchars($currentUser['status_text'], ENT_QUOTES, 'UTF-8') ?>">
                        <label>Тема</label>
                        <select name="theme_preference" data-placeholder="Выберите тему">
                            <option value="light" <?= $currentUser['theme_preference'] === 'light' ? 'selected' : '' ?>>Светлая</option>
                            <option value="dark" <?= $currentUser['theme_preference'] === 'dark' ? 'selected' : '' ?>>Тёмная</option>
                        </select>
                        <button type="submit">Сохранить</button>
                    </form>
                </div>
            </div>

            <div class="profile-bottom-actions">
                <a class="logout logout-bottom" href="logout.php">Выйти из профиля</a>
            </div>
        </div>
    </div>
    <script src="custom_selects.js"></script>
    <script>
        const profileAvatarInput = document.getElementById('profileAvatarInput');
        const profileAvatarButton = document.getElementById('profileAvatarButton');
        const profileAvatarPreview = document.getElementById('profileAvatarPreview');
        const profileAvatarFilename = document.getElementById('profileAvatarFilename');

        profileAvatarButton.addEventListener('click', function () {
            profileAvatarInput.click();
        });

        profileAvatarInput.addEventListener('change', function () {
            if (!profileAvatarInput.files || !profileAvatarInput.files[0]) {
                profileAvatarFilename.textContent = '';
                return;
            }

            profileAvatarFilename.textContent = profileAvatarInput.files[0].name;
            const reader = new FileReader();
            reader.onload = function (e) {
                profileAvatarPreview.src = e.target.result;
            };
            reader.readAsDataURL(profileAvatarInput.files[0]);
        });

        if (window.initCustomSelects) {
            window.initCustomSelects(document);
        }
    </script>
</body>
</html>
