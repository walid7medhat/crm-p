<?php

namespace App\Support\Osint;

/**
 * Usernames Sherlock may receive. Letters, numbers, dot, underscore, hyphen.
 * Must not start with a dash, so it can never be read as a CLI flag.
 */
final class OsintUsername
{
    public const PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,31}$/';

    public static function isValid(string $username): bool
    {
        return preg_match(self::PATTERN, $username) === 1;
    }

    public static function assert(string $username): void
    {
        if (! self::isValid($username)) {
            throw new \InvalidArgumentException('Invalid username.');
        }
    }
}
