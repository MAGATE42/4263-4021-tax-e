<?php

namespace App\Controller;

use App\Model\Client;
use App\Model\Ligne;
use App\Model\Reservation;
use App\Model\User;
use flight\Engine;
use flight\Session;

class ReservationController
{
    public function __construct(
        private Engine $app,
        private Reservation $reservations,
        private Client $clients,
        private Ligne $lignes,
        private User $users,
        private Session $session
    ) {}

    private function requireLogin(): void
    {
        $userId = $this->session->get('user_id');
        if ($userId === null) {
            $this->app->redirect('/login'); exit;
        }
        $user = $this->users->find((int) $userId);
        if ($user === null) {
            $this->session->clear();
            $this->app->redirect('/login'); exit;
        }
        $this->session->set('role', $user['role']);
        $this->session->set('email', $user['email']);
    }

    private function isGestionnaire(): bool
    {
        return in_array($this->session->get('role'), ['gestionnaire', 'administrateur'], true);
    }

    /** @param array<string,mixed> $reservation */
    private function requireOwnerOrGestionnaire(array $reservation): bool
    {
        if (!$this->isGestionnaire() && (int) $reservation['created_by'] !== (int) $this->session->get('user_id')) {
            $this->app->response()->status(403);
            $this->app->render('errors/403', ['message' => 'Vous ne pouvez modifier que vos réservations.']);
            return false;
        }
        return true;
    }

    public function index(): void
    {
        $this->requireLogin();
        $statut = (string) ($this->app->request()->query['statut'] ?? '');
        $this->app->render('reservations/index', [
            'reservations' => $this->reservations->all($statut),
            'statut' => $statut,
            'role' => $this->session->get('role'),
            'currentUserId' => (int) $this->session->get('user_id'),
            'flash' => $this->session->get('flash'),
        ]);
        $this->session->delete('flash');
    }

    /** @param int|string $id */
    public function show($id): void
    {
        $this->requireLogin();
        $id = (int) $id;
        $r = $this->reservations->find($id);
        if ($r === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Réservation introuvable']);
            return;
        }
        $this->app->render('reservations/show', [
            'reservation' => $r,
            'canEdit' => $this->isGestionnaire() || (int) $r['created_by'] === (int) $this->session->get('user_id'),
            'canCancel' => $this->isGestionnaire() && $r['statut'] !== 'annulee',
        ]);
    }

    public function create(): void
    {
        $this->requireLogin();
        $this->app->render('reservations/form', [
            'reservation' => null,
            'clients' => $this->clients->paginate(1000, 0),
            'lignes' => $this->lignes->all(),
            'errors' => [],
            'role' => $this->session->get('role'),
        ]);
    }

    public function store(): void
    {
        $this->requireLogin();
        $d = $this->readForm();
        if (!$this->isGestionnaire()) {
            $d['statut'] = 'en_attente';
        }
        $errors = $this->validate($d);
        if ($errors !== []) {
            $this->app->render('reservations/form', [
                'reservation' => $d,
                'clients' => $this->clients->paginate(1000, 0),
                'lignes' => $this->lignes->all(),
                'errors' => $errors,
                'role' => $this->session->get('role'),
            ]);
            return;
        }
        $this->reservations->create($d, (int) $this->session->get('user_id'));
        $this->session->set('flash', 'Réservation créée.');
        $this->app->redirect('/reservations');
    }

    /** @param int|string $id */
    public function edit($id): void
    {
        $this->requireLogin();
        $id = (int) $id;
        $r = $this->reservations->find($id);
        if ($r === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Réservation introuvable']);
            return;
        }
        if (!$this->requireOwnerOrGestionnaire($r)) return;
        $this->app->render('reservations/form', [
            'reservation' => $r,
            'clients' => $this->clients->paginate(1000, 0),
            'lignes' => $this->lignes->all(),
            'errors' => [],
            'role' => $this->session->get('role'),
        ]);
    }

    /** @param int|string $id */
    public function update($id): void
    {
        $this->requireLogin();
        $id = (int) $id;
        $reservation = $this->reservations->find($id);
        if ($reservation === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Réservation introuvable']);
            return;
        }
        if (!$this->requireOwnerOrGestionnaire($reservation)) return;
        if (!$this->isGestionnaire() && $reservation['statut'] === 'annulee') {
            $this->app->response()->status(403);
            $this->app->render('errors/403', ['message' => 'Une réservation annulée ne peut plus être modifiée.']);
            return;
        }
        $d = $this->readForm();
        if (!$this->isGestionnaire() && $d['statut'] === 'annulee') {
            $this->app->response()->status(403);
            $this->app->render('errors/403', ['message' => 'Seul un gestionnaire peut annuler une réservation.']);
            return;
        }
        $errors = $this->validate($d);
        if ($errors !== []) {
            $d['id'] = $id;
            $this->app->render('reservations/form', [
                'reservation' => $d,
                'clients' => $this->clients->paginate(1000, 0),
                'lignes' => $this->lignes->all(),
                'errors' => $errors,
                'role' => $this->session->get('role'),
            ]);
            return;
        }
        $this->reservations->update($id, $d);
        $this->session->set('flash', 'Réservation modifiée.');
        $this->app->redirect('/reservations');
    }

    /** @param int|string $id */
    public function delete($id): void
    {
        $this->requireLogin();
        $id = (int) $id;
        if (!$this->isGestionnaire()) {
            $this->app->response()->status(403);
            $this->app->render('errors/403', ['message' => 'Seul un gestionnaire peut annuler une réservation.']);
            return;
        }
        if ($this->reservations->find($id) === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Réservation introuvable']);
            return;
        }
        $this->reservations->cancel($id);
        $this->session->set('flash', 'Réservation annulée.');
        $this->app->redirect('/reservations');
    }

    /** @return array{client_id:string,ligne_id:string,places:string,statut:string} */
    private function readForm(): array
    {
        return [
            'client_id' => (string) ($this->app->request()->data['client_id'] ?? ''),
            'ligne_id' => (string) ($this->app->request()->data['ligne_id'] ?? ''),
            'places' => (string) ($this->app->request()->data['places'] ?? '1'),
            'statut' => (string) ($this->app->request()->data['statut'] ?? 'en_attente'),
        ];
    }

    /** @param array{client_id:string,ligne_id:string,places:string,statut:string} $d
     *  @return array<string,string>
     */
    private function validate(array $d): array
    {
        $e = [];
        if ($d['client_id'] === '' || $this->clients->find((int) $d['client_id']) === null) $e['client_id'] = 'Client requis.';
        if ($d['ligne_id'] === '' || $this->lignes->find((int) $d['ligne_id']) === null) $e['ligne_id'] = 'Ligne requise.';
        if (filter_var($d['places'], FILTER_VALIDATE_INT) === false || (int) $d['places'] < 1) $e['places'] = 'Au moins 1 place.';
        if (!in_array($d['statut'], ['en_attente','confirmee','annulee'], true)) $e['statut'] = 'Statut invalide.';
        return $e;
    }
}