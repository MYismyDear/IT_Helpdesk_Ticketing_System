<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Request;
use App\Helpers\Session;
use App\Repositories\AuditLogRepository;
use Throwable;

/**
 * Centralized audit logging service with automatic redaction of sensitive fields.
 */
final class AuditLogService
{
    private const REDACTED_KEYS = [
        'password',
        'password_hash',
        'current_password',
        'new_password',
        'confirm_password',
        'token',
        'csrf_token',
        '_csrf_token',
        'session_id',
        'secret',
    ];

    private AuditLogRepository $repository;

    public function __construct(?AuditLogRepository $repository = null)
    {
        $this->repository = $repository ?? new AuditLogRepository();
    }

    /**
     * @param array<string, mixed>|null $metadata
     */
    public function log(
        string $action,
        string $entityType,
        int|string|null $entityId = null,
        string $result = 'success',
        ?array $metadata = null,
        ?int $overrideUserId = null,
        ?Request $request = null
    ): void {
        try {
            $req = $request ?? new Request();
            $userId = $overrideUserId ?? (Session::has('auth_user_id') ? (int) Session::get('auth_user_id') : null);
            $cleanMeta = $metadata !== null ? $this->sanitizeMetadata($metadata) : null;

            $this->repository->insert(
                $userId,
                $action,
                $entityType,
                $entityId !== null ? (string) $entityId : null,
                $req->ip(),
                $req->userAgent(),
                $result,
                $cleanMeta
            );
        } catch (Throwable $e) {
            error_log('Audit logging failed: ' . $e->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    private function sanitizeMetadata(array $metadata): array
    {
        $clean = [];
        foreach ($metadata as $key => $value) {
            $lower = strtolower((string) $key);
            $isSensitive = false;
            foreach (self::REDACTED_KEYS as $needle) {
                if (str_contains($lower, $needle)) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                $clean[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $clean[$key] = $this->sanitizeMetadata($value);
            } else {
                $clean[$key] = $value;
            }
        }
        return $clean;
    }
}
