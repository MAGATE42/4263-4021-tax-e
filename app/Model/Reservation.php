<?php

namespace App\Model;

use flight\database\SimplePdo;

class Reservation
{
    public function __construct(private SimplePdo $db) {}

    /** @return array<int,\flight\util\Collection|array<string,mixed>> */
    public function all(string $statut = ''): array
    {
        $sql = 'SELECT r.*, c.nom AS client_nom, l.depart, l.arrivee, l.prix
                FROM reservation r
                JOIN client c ON c.id = r.client_id
                JOIN ligne l ON l.id = r.ligne_id';
        $params = [];
        if ($statut !== '') { $sql .= ' WHERE r.statut = ?'; $params[] = $statut; }
        $sql .= ' ORDER BY r.created_at DESC';
        return $this->db->fetchAll($sql, $params);
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->fetchRow(
            'SELECT r.*, c.nom AS client_nom, c.telephone, l.depart, l.arrivee, l.prix
             FROM reservation r
             JOIN client c ON c.id = r.client_id
             JOIN ligne l ON l.id = r.ligne_id
             WHERE r.id = ?', [$id]
        );
        if ($row === null || count($row) === 0) {
            return null;
        }
        return $row->getData();
    }

    /** @param array{client_id:string,ligne_id:string,places:string,statut:string} $d */
    public function create(array $d, int $createdBy): int
    {
        $this->db->runQuery(
            'INSERT INTO reservation (client_id, ligne_id, created_by, places, statut) VALUES (?, ?, ?, ?, ?)',
            [(int) $d['client_id'], (int) $d['ligne_id'], $createdBy, (int) $d['places'], $d['statut']]
        );
        return (int) $this->db->lastInsertId();
    }

    /** @param array{client_id:string,ligne_id:string,places:string,statut:string} $d */
    public function update(int $id, array $d): void
    {
        $this->db->runQuery(
            'UPDATE reservation SET client_id = ?, ligne_id = ?, places = ?, statut = ? WHERE id = ?',
            [(int) $d['client_id'], (int) $d['ligne_id'], (int) $d['places'], $d['statut'], $id]
        );
    }

    public function cancel(int $id): void
    {
        $this->db->runQuery("UPDATE reservation SET statut = 'annulee' WHERE id = ?", [$id]);
    }

    public function recent(): array
    {
        return $this->db->fetchAll(
            'SELECT r.id, c.nom, l.depart, l.arrivee, r.places, r.statut
             FROM reservation r JOIN client c ON c.id = r.client_id
             JOIN ligne l ON l.id = r.ligne_id ORDER BY r.created_at DESC, r.id DESC LIMIT 5'
        );
    }

    public function popularRoute(): ?string
    {
        $route = $this->db->fetchField(
            "SELECT l.depart || ' → ' || l.arrivee FROM reservation r
             JOIN ligne l ON l.id = r.ligne_id WHERE r.statut != 'annulee'
             GROUP BY l.id ORDER BY COUNT(*) DESC, l.id LIMIT 1"
        );
        return $route ? (string) $route : null;
    }

    public function lastWeek(): array
    {
        return $this->db->fetchAll(
            "WITH RECURSIVE days(day) AS (
                SELECT date('now', '-6 days') UNION ALL
                SELECT date(day, '+1 day') FROM days WHERE day < date('now')
             )
             SELECT day, COUNT(r.id) AS quantity FROM days
             LEFT JOIN reservation r ON date(r.created_at) = day GROUP BY day ORDER BY day"
        );
    }

    public function total(): int
    {
        return (int) $this->db->fetchField('SELECT COUNT(*) FROM reservation');
    }

    public function chiffreAffaires(): float
    {
        return (float) $this->db->fetchField(
            "SELECT COALESCE(SUM(r.places * l.prix), 0)
             FROM reservation r JOIN ligne l ON l.id = r.ligne_id
             WHERE r.statut != 'annulee'"
        );
    }
}
