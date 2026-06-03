<?php
require __DIR__ . '/../init.php';
require_once __DIR__ . '/../src/Services/ModerationService.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
if (!ModerationService::isAdmin($pdo, $userId)) {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="page">
        <div class="main-card">
            <h1 class="title">Админка Nexus</h1>
            <div class="panel-actions">
                <a class="secondary-link" href="../index.php">Назад в чаты</a>
            </div>

            <div id="adminStats" class="search-result">Загрузка статистики...</div>
            <h3>Жалобы</h3>
            <div id="adminReports" class="search-result">Загрузка жалоб...</div>
        </div>
    </div>
    <script src="../js/admin/dashboard.js"></script>
</body>
</html>
