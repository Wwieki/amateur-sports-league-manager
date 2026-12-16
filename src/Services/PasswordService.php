<?php

declare(strict_types=1);

class PasswordService
{
    public static function hash(string $password): string
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash($password, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost' => 4,
                'threads' => 1,
            ]);
        }

        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verify(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    public static function needsRehash(string $hash): bool
    {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_needs_rehash($hash, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost' => 4,
                'threads' => 1,
            ]);
        }

        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function validateStrength(string $password): ?string
    {
        $length = mb_strlen($password);
        if ($length < 8) {
            return 'Hasło musi mieć co najmniej 8 znaków.';
        }

        if ($length > 128) {
            return 'Hasło nie może być dłuższe niż 128 znaków.';
        }

        if (!preg_match('/\p{L}/u', $password)) {
            return 'Hasło musi zawierać co najmniej jedną literę.';
        }

        if (!preg_match('/\d/', $password)) {
            return 'Hasło musi zawierać co najmniej jedną cyfrę.';
        }

        return null;
    }

    public static function getAlgorithmLabel(): string
    {
        return defined('PASSWORD_ARGON2ID') ? 'Argon2id' : 'Bcrypt (cost 12)';
    }
}
