<?php

namespace App\Model;

use flight\database\SimplePdo;

class Client
{
    public function __construct(private SimplePdo $db) {}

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
        return (int) $this->db->fetchColumn($sql, $params);
    }

    public function find(int $id): ?array
    {
        $row = $this->db->fetchRow('SELECT * FROM client WHERE id = ?', [$id]);
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $this->db->run(
            'INSERT INTO client (nom, telephone, email) VALUES (?, ?, ?)',
            [$data['nom'], $data['telephone'], $data['email'] ?: null]
        );
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->db->run(
            'UPDATE client SET nom = ?, telephone = ?, email = ? WHERE id = ?',
            [$data['nom'], $data['telephone'], $data['email'] ?: null, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->run('DELETE FROM client WHERE id = ?', [$id]);
    }

    public function hasReservations(int $id): bool
    {
        return (int) $this->db->fetchColumn(
            'SELECT COUNT(*) FROM reservation WHERE client_id = ?',
            [$id]
        ) > 0;
    }
}