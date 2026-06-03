<?php
require __DIR__ . '/../init.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script is CLI only.\n");
    exit(1);
}

$args = $argv;
array_shift($args);

$params = [];
foreach ($args as $arg) {
    if (strpos($arg, '--') !== 0) {
        continue;
    }
    $parts = explode('=', substr($arg, 2), 2);
    $key = $parts[0];
    $value = $parts[1] ?? '';
    $params[$key] = $value;
}

$bootstrapToken = getenv('NEXUS_ADMIN_BOOTSTRAP_TOKEN');
$providedToken = $params['token'] ?? '';

if (!$bootstrapToken || $providedToken === '' || !hash_equals($bootstrapToken, $providedToken)) {
    fwrite(STDERR, "Invalid bootstrap token. Use --token=...\n");
    exit(1);
}

$email = isset($params['email']) ? trim((string) $params['email']) : '';
$userTag = isset($params['user-tag']) ? trim((string) $params['user-tag']) : '';

if ($email === '' && $userTag === '') {
    fwrite(STDERR, "Specify --email=... or --user-tag=...\n");
    exit(1);
}

if ($email !== '') {
    $stmt = $pdo->prepare('SELECT id, nickname, email, user_tag, is_admin FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
} else {
    $stmt = $pdo->prepare('SELECT id, nickname, email, user_tag, is_admin FROM users WHERE user_tag = ? LIMIT 1');
    $stmt->execute([$userTag]);
}

$user = $stmt->fetch();
if (!$user) {
    fwrite(STDERR, "User not found.\n");
    exit(1);
}

if ((int) $user['is_admin'] === 1) {
    fwrite(STDOUT, "User is already an admin.\n");
    exit(0);
}

$pdo->beginTransaction();
try {
    $upd = $pdo->prepare('UPDATE users SET is_admin = 1 WHERE id = ?');
    $upd->execute([(int) $user['id']]);

    $payload = json_encode([
        'bootstrap' => true,
        'identifier' => $email !== '' ? 'email' : 'user_tag',
    ], JSON_UNESCAPED_UNICODE);

    $audit = $pdo->prepare(
        'INSERT INTO admin_audit_log (actor_user_id, target_user_id, action_type, action_payload)
         VALUES (?, ?, ?, ?)'
    );
    $audit->execute([(int) $user['id'], (int) $user['id'], 'bootstrap_admin', $payload]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Failed to create admin: " . $e->getMessage() . "\n");
    exit(1);
}

fwrite(
    STDOUT,
    "Admin granted: #" . (int) $user['id'] . " @" . $user['user_tag'] . " <" . $user['email'] . ">\n"
);
