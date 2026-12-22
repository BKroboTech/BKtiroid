<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;

final class UserRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return $this->db->first('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        return $this->db->first('SELECT * FROM users WHERE email = ?', [self::normalizeEmail($email)]);
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_map('intval', array_column($this->db->all('SELECT id FROM users ORDER BY id'), 'id'));
    }

    public function count(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM users');
    }

    /**
     * @param array{name: ?string, email: string, password_hash: string, pin_hash: string, locale: string, timezone: string} $data
     */
    public function create(array $data): int
    {
        $now = Database::now();
        $this->db->execute(
            'INSERT INTO users (name, email, password_hash, pin_hash, locale, theme, timezone, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['name'],
                self::normalizeEmail($data['email']),
                $data['password_hash'],
                $data['pin_hash'],
                $data['locale'],
                'auto',
                $data['timezone'],
                $now,
                $now,
            ]
        );

        return $this->db->lastInsertId();
    }

    public function recordPinFailure(int $id, int $failures, ?string $lockedUntil): void
    {
        $this->db->execute(
            'UPDATE users SET pin_failures = ?, pin_locked_until = ?, updated_at = ? WHERE id = ?',
            [$failures, $lockedUntil, Database::now(), $id]
        );
    }

    public function recordPasswordFailure(int $id, int $failures, ?string $lockedUntil): void
    {
        $this->db->execute(
            'UPDATE users SET password_failures = ?, password_locked_until = ?, updated_at = ? WHERE id = ?',
            [$failures, $lockedUntil, Database::now(), $id]
        );
    }

    public function resetPinFailures(int $id): void
    {
        $this->db->execute(
            'UPDATE users SET pin_failures = 0, pin_locked_until = NULL, updated_at = ? WHERE id = ?',
            [Database::now(), $id]
        );
    }

    /** A successful password sign-in also clears PIN failures ("PIN'i unuttum → şifreyle gir"). */
    public function resetAllFailures(int $id): void
    {
        $this->db->execute(
            'UPDATE users SET pin_failures = 0, pin_locked_until = NULL,
                password_failures = 0, password_locked_until = NULL, updated_at = ? WHERE id = ?',
            [Database::now(), $id]
        );
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $this->db->execute('UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?', [$hash, Database::now(), $id]);
    }

    public function updatePinHash(int $id, string $hash): void
    {
        $this->db->execute('UPDATE users SET pin_hash = ?, updated_at = ? WHERE id = ?', [$hash, Database::now(), $id]);
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /** @param array{locale?: string, theme?: string} $prefs already validated; missing keys stay as they are */
    public function updatePreferences(int $id, array $prefs): void
    {
        foreach (['locale', 'theme'] as $column) {
            if (isset($prefs[$column])) {
                $this->db->execute("UPDATE users SET {$column} = ?, updated_at = ? WHERE id = ?", [$prefs[$column], Database::now(), $id]);
            }
        }
    }
}
