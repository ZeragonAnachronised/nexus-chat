<?php
require __DIR__ . '/../init.php';

$migrationsDir = __DIR__ . '/../database/migrations';

if (!is_dir($migrationsDir)) {
    fwrite(STDERR, "Migrations directory not found.\n");
    exit(1);
}

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        migration_name VARCHAR(255) NOT NULL UNIQUE,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    )'
);

$files = glob($migrationsDir . '/*.sql');
sort($files);

if (!$files) {
    fwrite(STDOUT, "No migrations found.\n");
    exit(0);
}

$selectStmt = $pdo->prepare('SELECT id FROM schema_migrations WHERE migration_name = ? LIMIT 1');
$insertStmt = $pdo->prepare('INSERT INTO schema_migrations (migration_name) VALUES (?)');

foreach ($files as $file) {
    $name = basename($file);
    $selectStmt->execute([$name]);
    if ($selectStmt->fetch()) {
        fwrite(STDOUT, "Skipping {$name} (already applied)\n");
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Failed to read {$name}\n");
        exit(1);
    }

    try {
        $pdo->beginTransaction();
        $pdo->exec($sql);
        $insertStmt->execute([$name]);
        $pdo->commit();
        fwrite(STDOUT, "Applied {$name}\n");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        fwrite(STDERR, "Migration {$name} failed: " . $e->getMessage() . "\n");
        exit(1);
    }
}

fwrite(STDOUT, "Migrations complete.\n");
