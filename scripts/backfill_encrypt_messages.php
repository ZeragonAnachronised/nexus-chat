<?php
require __DIR__ . '/../init.php';
require_once __DIR__ . '/../lib/CryptoService.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$batchSize = 500;

function backfillTable(PDO $pdo, string $table, string $chatIdColumn, int $batchSize): int
{
    $select = $pdo->prepare(
        "SELECT id, {$chatIdColumn} AS chat_id, sender_id, message_text
         FROM {$table}
         WHERE message_text IS NOT NULL
           AND message_text <> ''
           AND (message_ciphertext IS NULL OR message_ciphertext = '')
         ORDER BY id ASC
         LIMIT {$batchSize}"
    );

    $update = $pdo->prepare(
        "UPDATE {$table}
         SET message_ciphertext = ?, message_nonce = ?, message_tag = ?, message_key_version = ?, message_text = NULL
         WHERE id = ?"
    );

    $total = 0;
    while (true) {
        $select->execute();
        $rows = $select->fetchAll();
        if (!$rows) {
            break;
        }

        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                $encrypted = CryptoService::encrypt((string) $row['message_text'], [
                    'chat_type' => $table === 'private_messages' ? 'private' : 'group',
                    'chat_id' => (int) $row['chat_id'],
                ]);

                $update->execute([
                    $encrypted['ciphertext'],
                    $encrypted['nonce'],
                    $encrypted['tag'],
                    $encrypted['key_version'],
                    (int) $row['id'],
                ]);
                $total++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        fwrite(STDOUT, "{$table}: processed {$total}\n");
    }

    return $total;
}

try {
    $privateTotal = backfillTable($pdo, 'private_messages', 'chat_id', $batchSize);
    $groupTotal = backfillTable($pdo, 'group_messages', 'group_chat_id', $batchSize);
} catch (Throwable $e) {
    fwrite(STDERR, "Backfill failed: " . $e->getMessage() . "\n");
    exit(1);
}

fwrite(STDOUT, "Backfill complete. private={$privateTotal}, group={$groupTotal}\n");
