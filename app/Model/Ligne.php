<?php

namespace App\Model;

use flight\database\SimplePdo;

class Ligne
{
    public function __construct(private SimplePdo $db) {}

    /** @return array<int,\flight\util\Collection|array<string,mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll('SELECT * FROM ligne ORDER BY depart, arrivee');
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->fetchRow('SELECT * FROM ligne WHERE id = ?', [$id]);
        return $row === null ? null : $row->getData();
    }

    /** @param array{depart:string,arrivee:string,prix:string,duree_min:string} $d */
    public function create(array $d): int
    {
        $this->db->runQuery(
            'INSERT INTO ligne (depart, arrivee, prix, duree_min) VALUES (?, ?, ?, ?)',
            [$d['depart'], $d['arrivee'], (float) $d['prix'], $d['duree_min'] !== '' ? (int) $d['duree_min'] : null]
        );
        return (int) $this->db->lastInsertId();
    }

    /** @param array{depart:string,arrivee:string,prix:string,duree_min:string} $d */
    public function update(int $id, array $d): void
    {
        $this->db->runQuery(
            'UPDATE ligne SET depart = ?, arrivee = ?, prix = ?, duree_min = ? WHERE id = ?',
            [$d['depart'], $d['arrivee'], (float) $d['prix'], $d['duree_min'] !== '' ? (int) $d['duree_min'] : null, $id]
        );
    }

    public function delete(int $id): void
    {
        $this->db->runQuery('DELETE FROM ligne WHERE id = ?', [$id]);
    }

    public function hasReservations(int $id): bool
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM reservation WHERE ligne_id = ?', [$id]) > 0;
    }
}