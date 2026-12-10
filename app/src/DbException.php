<?php

declare(strict_types=1);

namespace App;

use PDOException;

/**
 * Database error. Errors raised by the stored procedures with THROW numbers
 * 50000–50999 carry messages meant for the user; anything else is logged
 * and shown as a generic message.
 */
final class DbException extends \RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $sqlErrorNumber = 0,
        private readonly bool $userFacing = false,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function fromPdo(PDOException $e, string $procedure): self
    {
        $number = (int) ($e->errorInfo[1] ?? 0);
        $raw = (string) ($e->errorInfo[2] ?? $e->getMessage());
        // "[Microsoft][ODBC Driver 18 for SQL Server][SQL Server]Message" -> "Message"
        $message = trim((string) preg_replace('/^(\[[^\]]*\])+/', '', $raw));

        if ($number >= 50000 && $number < 51000) {
            return new self($message, $number, true, $e);
        }
        if ($number === 2627 || $number === 2601) {
            return new self('That value is already in use. Please choose a different one.', $number, true, $e);
        }
        if ($number === 547) {
            return new self('This record is linked to other data and cannot be changed that way.', $number, true, $e);
        }

        error_log(sprintf('SQL error %d in %s: %s', $number, $procedure, $raw));
        return new self('A database error occurred. Please try again.', $number, false, $e);
    }

    public function isUserFacing(): bool
    {
        return $this->userFacing;
    }

    public function sqlErrorNumber(): int
    {
        return $this->sqlErrorNumber;
    }
}
