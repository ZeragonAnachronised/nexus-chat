<?php
require __DIR__ . '/../../init.php';
require_once __DIR__ . '/../../src/Services/AdminService.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$adminId = (int) $_SESSION['user_id'];
AdminService::requireAdmin($pdo, $adminId);

$reportId = isset($_POST['report_id']) ? (int) $_POST['report_id'] : 0;
$action = isset($_POST['action']) ? trim((string) $_POST['action']) : '';

if ($reportId <= 0 || !in_array($action, ['block_user', 'dismiss'], true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'bad_request'], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $pdo->prepare('SELECT id, reported_user_id, reason_code FROM message_reports WHERE id = ? LIMIT 1');
$stmt->execute([$reportId]);
$report = $stmt->fetch();
if (!$report) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'report_not_found'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo->beginTransaction();
try {
    if ($action === 'block_user') {
        AdminService::blockUser($pdo, $adminId, (int) $report['reported_user_id'], 'Жалоба: ' . (string) $report['reason_code']);
        $newStatus = 'resolved_blocked';
    } else {
        $newStatus = 'resolved_dismissed';
        AdminService::writeAudit($pdo, $adminId, (int) $report['reported_user_id'], 'dismiss_report', ['report_id' => $reportId]);
    }

    $upd = $pdo->prepare(
        'UPDATE message_reports
         SET status = ?, reviewed_at = NOW(), reviewed_by = ?
         WHERE id = ?'
    );
    $upd->execute([$newStatus, $adminId, $reportId]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server_error'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
