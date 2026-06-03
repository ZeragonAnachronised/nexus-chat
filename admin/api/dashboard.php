<?php
require __DIR__ . '/../../init.php';
require __DIR__ . '/../../chat_utils.php';
require_once __DIR__ . '/../../src/Services/AdminService.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = (int) $_SESSION['user_id'];
AdminService::requireAdmin($pdo, $userId);

$period = isset($_GET['period']) ? trim((string) $_GET['period']) : '7d';
$days = 7;
if ($period === '24h') {
    $days = 1;
} elseif ($period === '30d') {
    $days = 30;
}

$fromDate = (new DateTimeImmutable())->modify('-' . (int) $days . ' days')->format('Y-m-d H:i:s');

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS c
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND COLUMN_NAME = ?'
    );
    $stmt->execute([$table, $column]);
    $row = $stmt->fetch();
    return $row && (int) $row['c'] > 0;
}

if (columnExists($pdo, 'users', 'created_at')) {
    $newUsersStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM users WHERE created_at >= ?');
    $newUsersStmt->execute([$fromDate]);
    $newUsers = (int) $newUsersStmt->fetch()['c'];
} else {
    $newUsers = (int) $pdo->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'];
}

$blockedUsers = (int) $pdo->query('SELECT COUNT(*) AS c FROM users WHERE is_blocked = 1')->fetch()['c'];

$privateMessagesStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM private_messages WHERE created_at >= ?');
$privateMessagesStmt->execute([$fromDate]);
$privateMessages = (int) $privateMessagesStmt->fetch()['c'];

$groupMessagesStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM group_messages WHERE created_at >= ?');
$groupMessagesStmt->execute([$fromDate]);
$groupMessages = (int) $groupMessagesStmt->fetch()['c'];
$reportsOpen = (int) $pdo->query("SELECT COUNT(*) AS c FROM message_reports WHERE status = 'open'")->fetch()['c'];

echo json_encode([
    'ok' => true,
    'period' => $period,
    'stats' => [
        'new_users' => $newUsers,
        'blocked_users' => $blockedUsers,
        'private_messages' => $privateMessages,
        'group_messages' => $groupMessages,
        'open_reports' => $reportsOpen,
    ],
], JSON_UNESCAPED_UNICODE);
