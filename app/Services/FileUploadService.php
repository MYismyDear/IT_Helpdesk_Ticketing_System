<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Config;
use finfo;

/**
 * Validates and stores uploaded ticket attachments safely outside the web root.
 */
final class FileUploadService
{
    /**
     * @param array<string, mixed> $file Entry from $_FILES
     * @return array{ok: bool, error?: string, original_filename?: string, stored_filename?: string, mime_type?: string, file_size?: int, sha256_hash?: string}
     */
    public function storeTicketAttachment(array $file): array
    {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'No file uploaded.'];
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed (error code ' . $errorCode . ').'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid upload source.'];
        }

        $maxBytes = (int) Config::get('security.uploads.max_bytes', 5242880);
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'Attachment must be between 1 byte and ' . (int) ($maxBytes / 1048576) . ' MB.'];
        }

        $rawName = (string) ($file['name'] ?? '');
        $baseName = basename(str_replace('\\', '/', $rawName));

        // Reject null bytes, empty names, hidden dotfiles, or suspicious double extensions (e.g. shell.php.jpg)
        if ($baseName === '' || str_contains($rawName, "\0") || str_starts_with($baseName, '.')) {
            return ['ok' => false, 'error' => 'Invalid attachment filename.'];
        }
        if (preg_match('/\.(php\d*|phtml|phar|exe|sh|bat|cmd|js|html?|svg|cgi|pl|py)\./i', $baseName) === 1) {
            return ['ok' => false, 'error' => 'Dangerous double file extension rejected.'];
        }

        $ext = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
        /** @var array<int, string> $allowedExts */
        $allowedExts = (array) Config::get('security.uploads.allowed_extensions', ['jpg', 'jpeg', 'png', 'pdf']);
        if (!in_array($ext, $allowedExts, true)) {
            return ['ok' => false, 'error' => 'Only JPG, JPEG, PNG, and PDF files are permitted.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpPath);
        /** @var array<string, array<int, string>> $mimeMap */
        $mimeMap = (array) Config::get('security.uploads.allowed_mime_map', []);
        $allowedMimes = $mimeMap[$ext] ?? [];

        if (!in_array($detectedMime, $allowedMimes, true)) {
            return ['ok' => false, 'error' => 'Uploaded file content does not match its allowed file type.'];
        }

        $uploadsDir = (string) Config::get('app.uploads_path', dirname(__DIR__, 2) . '/storage/uploads');
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0750, true);
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = rtrim($uploadsDir, '/\\') . '/' . $storedName;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['ok' => false, 'error' => 'Unable to store uploaded attachment safely.'];
        }
        @chmod($destPath, 0640);

        $sha256 = (string) hash_file('sha256', $destPath);
        $sanitizedDisplayName = preg_replace('/[^\w.\- ()]/u', '_', $baseName) ?: ('attachment.' . $ext);

        return [
            'ok' => true,
            'original_filename' => mb_substr($sanitizedDisplayName, 0, 255),
            'stored_filename' => $storedName,
            'mime_type' => $detectedMime,
            'file_size' => $size,
            'sha256_hash' => $sha256,
        ];
    }

    public function resolveSafePath(string $storedFilename): ?string
    {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|pdf)$/', $storedFilename) !== 1) {
            return null;
        }
        $uploadsDir = realpath((string) Config::get('app.uploads_path', dirname(__DIR__, 2) . '/storage/uploads'));
        if ($uploadsDir === false) {
            return null;
        }
        $target = realpath($uploadsDir . DIRECTORY_SEPARATOR . $storedFilename);
        if ($target === false || !str_starts_with($target, $uploadsDir . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $target;
    }
}
