<?php

declare(strict_types=1);

namespace App\Validators;

/**
 * Server-side input validation and SQL sorting allowlist enforcement.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    public function required(string $field, mixed $value, string $label): self
    {
        if (trim((string) ($value ?? '')) === '') {
            $this->errors[$field] = "{$label} is required.";
        }
        return $this;
    }

    public function length(string $field, string $value, int $min, int $max, string $label): self
    {
        $len = mb_strlen(trim($value));
        if ($len < $min || $len > $max) {
            $this->errors[$field] = "{$label} must be between {$min} and {$max} characters.";
        }
        return $this;
    }

    public function email(string $field, string $value, string $label = 'Email Address'): self
    {
        $trimmed = trim($value);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_EMAIL) === false || mb_strlen($trimmed) > 190) {
            $this->errors[$field] = "Please provide a valid {$label}.";
        }
        return $this;
    }

    public function employeeId(string $field, string $value): self
    {
        if (preg_match('/^[A-Za-z0-9\-_]{3,32}$/', trim($value)) !== 1) {
            $this->errors[$field] = 'Employee ID must be 3-32 characters (letters, numbers, hyphens, underscores).';
        }
        return $this;
    }

    public function phone(string $field, string $value): self
    {
        if (preg_match('/^[0-9+\-\s()]{6,30}$/', trim($value)) !== 1) {
            $this->errors[$field] = 'Please provide a valid phone number (6-30 characters).';
        }
        return $this;
    }

    public function passwordPolicy(string $field, string $password): self
    {
        if (
            mb_strlen($password) < 12
            || preg_match('/[A-Z]/', $password) !== 1
            || preg_match('/[a-z]/', $password) !== 1
            || preg_match('/[0-9]/', $password) !== 1
            || preg_match('/[^A-Za-z0-9]/', $password) !== 1
        ) {
            $this->errors[$field] = 'Password must be at least 12 characters and include uppercase, lowercase, number, and special character.';
        }
        return $this;
    }

    public function matches(string $field, string $value, string $otherValue, string $message): self
    {
        if (!hash_equals($otherValue, $value)) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    /**
     * @param array<int, string|int> $allowed
     */
    public function in(string $field, string|int $value, array $allowed, string $label): self
    {
        if (!in_array($value, $allowed, true)) {
            $this->errors[$field] = "Invalid value selected for {$label}.";
        }
        return $this;
    }

    public function positiveInt(string $field, mixed $value, string $label): self
    {
        if (!preg_match('/^[1-9]\d*$/', (string) $value)) {
            $this->errors[$field] = "{$label} must be a valid positive identifier.";
        }
        return $this;
    }

    public function optionalDate(string $field, string $value, string $label): self
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return $this;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $trimmed);
        if ($dt === false || $dt->format('Y-m-d') !== $trimmed) {
            $this->errors[$field] = "{$label} must be a valid date (YYYY-MM-DD).";
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        $this->errors[$field] = $message;
        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): string
    {
        return reset($this->errors) ?: 'Validation failed.';
    }

    /**
     * Strictly allowlist dynamic ORDER BY columns to prevent SQL injection.
     *
     * @param array<string, string> $allowlist Map of user sort key => qualified SQL column
     */
    public static function safeSortColumn(string $requested, array $allowlist, string $defaultKey): string
    {
        return $allowlist[$requested] ?? $allowlist[$defaultKey];
    }

    public static function safeSortDirection(string $direction): string
    {
        return strtoupper(trim($direction)) === 'ASC' ? 'ASC' : 'DESC';
    }
}
