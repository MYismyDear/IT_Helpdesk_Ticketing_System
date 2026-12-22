<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Output escaping and safe HTML rendering helpers.
 */
final class Html
{
    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfField(): string
    {
        $token = self::e(Csrf::token());
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    public static function methodField(string $method): string
    {
        $safe = self::e(strtoupper($method));
        return '<input type="hidden" name="_method" value="' . $safe . '">';
    }

    public static function statusBadge(string $status): string
    {
        return match ($status) {
            'open' => 'bg-primary',
            'assigned' => 'bg-info text-dark',
            'in_progress' => 'bg-warning text-dark',
            'pending' => 'bg-secondary',
            'resolved' => 'bg-success',
            'closed' => 'bg-dark',
            'reopened' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    public static function priorityBadge(string $priority): string
    {
        return match ($priority) {
            'critical' => 'bg-danger',
            'high' => 'bg-warning text-dark',
            'medium' => 'bg-info text-dark',
            'low' => 'bg-secondary',
            default => 'bg-secondary',
        };
    }

    public static function conditionBadge(string $condition): string
    {
        return match ($condition) {
            'good' => 'bg-success',
            'needs_inspection' => 'bg-warning text-dark',
            'damaged' => 'bg-danger',
            'under_maintenance' => 'bg-info text-dark',
            'retired' => 'bg-dark',
            default => 'bg-secondary',
        };
    }

    public static function label(string $slug): string
    {
        return I18n::t(ucwords(str_replace('_', ' ', $slug)));
    }

    public static function t(string $text, array $params = []): string
    {
        return I18n::t($text, $params);
    }
}
