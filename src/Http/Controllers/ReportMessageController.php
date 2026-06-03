<?php

require_once __DIR__ . '/../../Services/ModerationService.php';

class ReportMessageController
{
    public static function handle(PDO $pdo): void
    {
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

        $chatType = isset($_POST['chat_type']) ? trim((string) $_POST['chat_type']) : '';
        $messageId = isset($_POST['message_id']) ? (int) $_POST['message_id'] : 0;
        $reasonCode = isset($_POST['reason_code']) ? trim((string) $_POST['reason_code']) : 'abuse';
        $reasonText = isset($_POST['reason_text']) ? trim((string) $_POST['reason_text']) : '';
        $reporterUserId = (int) $_SESSION['user_id'];

        if (!in_array($chatType, ['private', 'group'], true) || $messageId <= 0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'bad_request'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $ok = ModerationService::createMessageReport(
            $pdo,
            $chatType,
            $messageId,
            $reporterUserId,
            $reasonCode !== '' ? $reasonCode : 'abuse',
            mb_substr($reasonText, 0, 500)
        );

        if (!$ok) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'cannot_report_message'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    }
}
