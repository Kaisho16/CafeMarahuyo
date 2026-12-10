<?php

declare(strict_types=1);

namespace App;

/**
 * Collects per-field validation errors for API input.
 * Field names match the form field names used by the JavaScript.
 */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];

    /** @param array<string,mixed> $data */
    public function __construct(private readonly array $data)
    {
    }

    public function string(string $field, bool $required = false, int $max = 255, int $min = 0, ?string $label = null): ?string
    {
        $label ??= $this->label($field);
        $value = $this->data[$field] ?? null;
        if ($value !== null && !is_scalar($value)) {
            return $this->fail($field, "{$label} is invalid.");
        }
        $value = trim((string) ($value ?? ''));
        if ($value === '') {
            return $required ? $this->fail($field, "{$label} is required.") : null;
        }
        $length = mb_strlen($value);
        if ($length < $min) {
            return $this->fail($field, "{$label} must be at least {$min} characters.");
        }
        if ($length > $max) {
            return $this->fail($field, "{$label} must be {$max} characters or fewer.");
        }
        return $value;
    }

    public function int(string $field, bool $required = false, ?int $min = null, ?int $max = null, ?string $label = null): ?int
    {
        $label ??= $this->label($field);
        $value = $this->data[$field] ?? null;
        if ($value === null || $value === '') {
            return $required ? $this->fail($field, "{$label} is required.") : null;
        }
        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }
        if (!is_int($value) && !(is_string($value) && preg_match('/^-?\d{1,9}$/', trim($value)))) {
            return $this->fail($field, "{$label} must be a whole number.");
        }
        $value = (int) $value;
        if ($min !== null && $value < $min) {
            return $this->fail($field, "{$label} must be at least {$min}.");
        }
        if ($max !== null && $value > $max) {
            return $this->fail($field, "{$label} must be at most " . number_format($max) . '.');
        }
        return $value;
    }

    /** Money / decimal with up to 2 decimals, returned as a string for exact binding. */
    public function decimal(string $field, bool $required = false, float $min = 0, float $max = 1000000, ?string $label = null): ?string
    {
        $label ??= $this->label($field);
        $value = $this->data[$field] ?? null;
        if ($value === null || $value === '') {
            return $required ? $this->fail($field, "{$label} is required.") : null;
        }
        $text = is_string($value) ? trim($value) : (is_int($value) || is_float($value) ? (string) $value : '');
        if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $text)) {
            return $this->fail($field, "{$label} must be an amount like 125.50.");
        }
        $number = (float) $text;
        if ($number < $min || $number > $max) {
            return $this->fail($field, "{$label} must be between " . number_format($min) . ' and ' . number_format($max) . '.');
        }
        return $text;
    }

    public function date(string $field, bool $required = false, ?string $label = null): ?string
    {
        $label ??= $this->label($field);
        $value = $this->data[$field] ?? null;
        if ($value === null || $value === '') {
            return $required ? $this->fail($field, "{$label} is required.") : null;
        }
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($date === false || $date->format('Y-m-d') !== $value) {
            return $this->fail($field, "{$label} must be a valid date.");
        }
        return $value;
    }

    public function bool(string $field, bool $default = false): bool
    {
        $value = $this->data[$field] ?? null;
        if ($value === null || $value === '') {
            return $default;
        }
        return filter_var($value, FILTER_VALIDATE_BOOL);
    }

    /** @param list<string> $allowed */
    public function oneOf(string $field, array $allowed, bool $required = false, ?string $default = null, ?string $label = null): ?string
    {
        $label ??= $this->label($field);
        $value = $this->data[$field] ?? null;
        if ($value === null || $value === '') {
            return $required ? $this->fail($field, "{$label} is required.") : $default;
        }
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            return $this->fail($field, "Choose a valid {$label}.");
        }
        return $value;
    }

    /** Unmodified input (used for passwords, which must not be trimmed). */
    public function rawValues(): array
    {
        return $this->data;
    }

    public function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }

    public function failed(): bool
    {
        return $this->errors !== [];
    }

    public function throwIfFailed(): void
    {
        if ($this->errors !== []) {
            throw new HttpError(422, 'Please check the highlighted fields.', $this->errors);
        }
    }

    private function fail(string $field, string $message): null
    {
        $this->addError($field, $message);
        return null;
    }

    private function label(string $field): string
    {
        $words = preg_replace('/(?<!^)[A-Z]/', ' $0', $field) ?? $field;
        return ucfirst(strtolower($words));
    }
}
