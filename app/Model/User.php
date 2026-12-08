<?php

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;

class User
{
    public function __construct(private SimplePdo $db) {}

    public function findByEmail(string $email): ?Collection
    {
        $row = $this->db->fetchRow('SELECT * FROM user WHERE email = ? AND deleted_at IS NULL', [$email]);
        return $row === null || count($row) === 0 ? null : $row;
    }

    public function emailExists(string $email): bool
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM user WHERE email = ?', [$email]) > 0;
    }

    public function find(int $id): ?Collection
    {
        $row = $this->db->fetchRow('SELECT * FROM user WHERE id = ? AND deleted_at IS NULL', [$id]);
        return $row === null || count($row) === 0 ? null : $row;
    }

    public function emailInUse(string $email, int $exceptId): bool
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM user WHERE email = ? AND id != ?',
            [$email, $exceptId]
        ) > 0;
    }

    public function create(string $email, string $passwordHash): int
    {
        $this->db->runQuery(
            "INSERT INTO user (email, password_hash, role) VALUES (?, ?, 'utilisateur')",
            [$email, $passwordHash]
        );
        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $email): void
    {
        $this->db->runQuery('UPDATE user SET email = ? WHERE id = ?', [$email, $id]);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->db->runQuery('UPDATE user SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    /** @return array<int,Collection|array<string,mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll('SELECT * FROM user WHERE deleted_at IS NULL ORDER BY created_at DESC');
    }

    /** @return array<int,Collection|array<string,mixed>> */
    public function trash(): array
    {
        return $this->db->fetchAll('SELECT * FROM user WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC');
    }

    public function updateRole(int $id, string $role): void
    {
        $this->db->runQuery('UPDATE user SET role = ? WHERE id = ?', [$role, $id]);
    }

    public function countAdmins(): int
    {
        return (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM user WHERE role = 'administrateur' AND deleted_at IS NULL"
        );
    }

    public function moveToTrash(int $id): void
    {
        $this->db->runQuery('UPDATE user SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?', [$id]);
    }

    public function restore(int $id): void
    {
        $this->db->runQuery('UPDATE user SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
    }

    public function forceDelete(int $id): void
    {
        $this->db->runQuery('DELETE FROM user WHERE id = ? AND deleted_at IS NOT NULL', [$id]);
    }
}