<?php

declare(strict_types=1);

namespace App;

/** Password policy: 8–200 characters with at least one letter and one number. */
final class Passwords
{
    /** Validates the two fields and returns a bcrypt hash, or null when invalid. */
    public static function validateAndHash(Validator $v, string $field, string $confirmField): ?string
    {
        $data = $v->rawValues();
        $password = $data[$field] ?? '';
        $confirm = $data[$confirmField] ?? '';
        if (!is_string($password) || $password === '') {
            $v->addError($field, 'Enter a password.');
            return null;
        }
        if (strlen($password) < 8 || strlen($password) > 200) {
            $v->addError($field, 'Use 8 to 200 characters.');
            return null;
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $v->addError($field, 'Include at least one letter and one number.');
            return null;
        }
        if (!is_string($confirm) || !hash_equals($password, $confirm)) {
            $v->addError($confirmField, 'The passwords do not match.');
            return null;
        }
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
