<?php
require __DIR__ . '/../lib/CryptoService.php';

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$sample = 'Smoke test message ' . date('c');
$ctx = ['chat_type' => 'private', 'chat_id' => 1];

try {
    $enc = CryptoService::encrypt($sample, $ctx);
    $dec = CryptoService::decrypt($enc['ciphertext'], $enc['nonce'], $enc['tag'], $enc['key_version'], $ctx);
} catch (Throwable $e) {
    fwrite(STDERR, "Crypto error: " . $e->getMessage() . "\n");
    exit(1);
}

if ($dec !== $sample) {
    fwrite(STDERR, "Smoke test failed.\n");
    exit(1);
}

fwrite(STDOUT, "OK: encryption/decryption works.\n");
