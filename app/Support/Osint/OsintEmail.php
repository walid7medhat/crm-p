<?php

namespace App\Support\Osint;

/**
 * One email address. Must not start with a dash, so it can never be a CLI flag.
 */
final class OsintEmail
{
    public const PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._%+\-]{0,63}@[A-Za-z0-9](?:[A-Za-z0-9\-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9\-]{0,61}[A-Za-z0-9])?)+$/';

    public static function isValid(string $email): bool
    {
        if (strlen($email) > 254 || str_contains($email, '..')) {
            return false;
        }

        return preg_match(self::PATTERN, $email) === 1;
    }

    public static function assert(string $email): void
    {
        if (! self::isValid($email)) {
            throw new \InvalidArgumentException('Invalid email.');
        }
    }
}
