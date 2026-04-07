<?php

function generateEmailCode(): string
{
    return (string) random_int(100000, 999999);
}

function sendEmail(string $to, string $subject, string $body): bool
{
    $to = trim($to);
    if ($to === '') {
        return false;
    }

    $from = 'no-reply@localhost';
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/plain; charset=UTF-8';
    $headers[] = 'From: ' . $from;

    $ok = @mail($to, $encodedSubject, $body, implode("\r\n", $headers));

    if ($ok) {
        return true;
    }

    // Dev-friendly fallback: write email to file when mail() isn't configured.
    $dir = __DIR__ . DIRECTORY_SEPARATOR . 'email_outbox';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $payload = "TO: {$to}\nSUBJECT: {$subject}\n\n{$body}\n";
    @file_put_contents($dir . DIRECTORY_SEPARATOR . 'last_email.txt', $payload);

    return false;
}

function normalizeEmail(string $email): string
{
    $email = trim($email);
    $email = preg_replace('/\s+/', '', $email);
    $email = mb_strtolower($email, 'UTF-8');
    return (string) $email;
}

