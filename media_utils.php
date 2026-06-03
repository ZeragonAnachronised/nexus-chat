<?php

function getStorageRootPath(): string
{
    return __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private';
}

function ensureStorageDirectory(string $relativePath): string
{
    $fullPath = getStorageRootPath() . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
    if (!is_dir($fullPath)) {
        mkdir($fullPath, 0777, true);
    }
    return $fullPath;
}

function getAllowedImageMimeMap(): array
{
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif'
    ];
}

function getAllowedDocumentMimeMap(): array
{
    return [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];
}

function storeUploadedAttachment(array $file, string $relativeDirectory, array $allowedMimeMap, int $maxSizeBytes): ?array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return null;
    }

    if (!isset($file['size']) || (int) $file['size'] <= 0 || (int) $file['size'] > $maxSizeBytes) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = (string) $finfo->file($file['tmp_name']);
    if (!isset($allowedMimeMap[$mimeType])) {
        return null;
    }

    $directory = ensureStorageDirectory($relativeDirectory);
    $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimeMap[$mimeType];
    $targetPath = $directory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return null;
    }

    return [
        'relative_path' => trim($relativeDirectory, '/\\') . '/' . $filename,
        'mime_type' => $mimeType,
        'original_name' => isset($file['name']) ? (string) $file['name'] : $filename,
        'size_bytes' => (int) $file['size'],
    ];
}

function storeUploadedImage(array $file, string $relativeDirectory): ?array
{
    return storeUploadedAttachment($file, $relativeDirectory, getAllowedImageMimeMap(), 8 * 1024 * 1024);
}

function buildAvatarUrl(int $userId): string
{
    return 'media.php?action=avatar&user_id=' . $userId;
}

function buildGroupAvatarUrl(int $groupId): string
{
    return 'media.php?action=group_avatar&group_id=' . $groupId;
}

function buildMessageImageUrl(string $chatType, int $messageId): string
{
    return 'media.php?action=message&chat_type=' . urlencode($chatType) . '&message_id=' . $messageId;
}

function sendFileResponse(string $path, string $mimeType): void
{
    if (!is_file($path)) {
        http_response_code(404);
        exit;
    }

    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=300');
    readfile($path);
    exit;
}
