<?php

namespace App\Model;

use flight\database\SimplePdo;

class Client
{
    public function __construct(private SimplePdo $db) {}

    /** @return array<int,\flight\util\Collection|array<string,mixed>> */
    public function paginate(int $limit, int $offset, string $search = ''): array
    {
        $sql = 'SELECT * FROM client';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE nom LIKE ? OR telephone LIKE ?';
            $like = '%' . $search . '%';
            $params = [$like, $like];
        }
        $sql .= ' ORDER BY nom ASC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;
        return $this->db->fetchAll($sql, $params);
    }

    public function count(string $search = ''): int
    {
        $sql = 'SELECT COUNT(*) FROM client';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE nom LIKE ? OR telephone LIKE ?';
            $like = '%' . $search . '%';
            $params = [$like, $like];
        }
        return (int) $this->db->fetchField($sql, $params);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->fetchRow('SELECT * FROM client WHERE id = ?', [$id]);
        if ($row === null || count($row) === 0) {
            return null;
        }
        return $row->getData();
    }

    /** @param array{nom:string,telephone:string,email:string} $data */
    public function create(array $data): int
    {
        $this->db->runQuery(
            'INSERT INTO client (nom, telephone, email) VALUES (?, ?, ?)',
            [$data['nom'], $data['telephone'], $data['email'] ?: null]
        );
        return (int) $this->db->lastInsertId();
    }

    /** @param array{nom:string,telephone:string,email:string} $data */
    public function update(int $id, array $data): void
    {
        $this->db->runQuery(
            'UPDATE client SET nom = ?, telephone = ?, email = ? WHERE id = ?',
            [$data['nom'], $data['telephone'], $data['email'] ?: null, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->transaction(function () use ($id): void {
            $this->db->runQuery(
                "DELETE FROM reservation WHERE client_id = ? AND statut = 'annulee'",
                [$id]
            );
            $this->db->runQuery('DELETE FROM client WHERE id = ?', [$id]);
        });
    }

    public function hasReservations(int $id): bool
    {
        return (int) $this->db->fetchField(
            "SELECT COUNT(*) FROM reservation WHERE client_id = ? AND statut != 'annulee'",
            [$id]
        ) > 0;
    }
}