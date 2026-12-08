<?php

namespace App\Controller;

use App\Model\Ligne;
use App\Model\User;
use flight\Engine;
use flight\Session;

class LigneController
{
    public function __construct(
        private Engine $app,
        private Ligne $lignes,
        private User $users,
        private Session $session
    ) {}

    private function requireLogin(): void
    {
        $userId = $this->session->get('user_id');
        if ($userId === null) {
            $this->app->redirect('/login');
            exit;
        }
        $user = $this->users->find((int) $userId);
        if ($user === null) {
            $this->session->clear();
            $this->app->redirect('/login');
            exit;
        }
        $this->session->set('role', $user['role']);
        $this->session->set('email', $user['email']);
    }

    private function requireGestionnaire(): void
    {
        $role = $this->session->get('role');
        if (!in_array($role, ['gestionnaire', 'administrateur'], true)) {
            $this->app->response()->status(403);
            $this->app->render('errors/403', ['message' => 'Accès réservé aux gestionnaires.']);
            exit;
        }
    }

    public function index(): void
    {
        $this->requireLogin();
        $this->app->render('lignes/index', [
            'lignes' => $this->lignes->all(),
            'flash' => $this->session->get('flash'),
            'role' => $this->session->get('role'),
        ]);
        $this->session->delete('flash');
    }

    public function create(): void
    {
        $this->requireLogin(); $this->requireGestionnaire();
        $this->app->render('lignes/form', ['ligne' => null, 'errors' => []]);
    }

    public function store(): void
    {
        $this->requireLogin(); $this->requireGestionnaire();
        $d = [
            'depart' => trim((string) ($this->app->request()->data['depart'] ?? '')),
            'arrivee' => trim((string) ($this->app->request()->data['arrivee'] ?? '')),
            'prix' => trim((string) ($this->app->request()->data['prix'] ?? '')),
            'duree_min' => trim((string) ($this->app->request()->data['duree_min'] ?? '')),
        ];
        $errors = $this->validate($d);
        if ($errors !== []) {
            $this->app->render('lignes/form', ['ligne' => $d, 'errors' => $errors]);
            return;
        }
        $this->lignes->create($d);
        $this->session->set('flash', 'Ligne créée.');
        $this->app->redirect('/lignes');
    }

    /** @param int|string $id */
    public function edit($id): void
    {
        $this->requireLogin(); $this->requireGestionnaire();
        $id = (int) $id;
        $l = $this->lignes->find($id);
        if ($l === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Ligne introuvable']);
            return;
        }
        $this->app->render('lignes/form', ['ligne' => $l, 'errors' => []]);
    }

    /** @param int|string $id */
    public function update($id): void
    {
        $this->requireLogin(); $this->requireGestionnaire();
        $id = (int) $id;
        if ($this->lignes->find($id) === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Ligne introuvable']);
            return;
        }
        $d = [
            'depart' => trim((string) ($this->app->request()->data['depart'] ?? '')),
            'arrivee' => trim((string) ($this->app->request()->data['arrivee'] ?? '')),
            'prix' => trim((string) ($this->app->request()->data['prix'] ?? '')),
            'duree_min' => trim((string) ($this->app->request()->data['duree_min'] ?? '')),
        ];
        $errors = $this->validate($d);
        if ($errors !== []) {
            $d['id'] = $id;
            $this->app->render('lignes/form', ['ligne' => $d, 'errors' => $errors]);
            return;
        }
        $this->lignes->update($id, $d);
        $this->session->set('flash', 'Ligne modifiée.');
        $this->app->redirect('/lignes');
    }

    /** @param int|string $id */
    public function delete($id): void
    {
        $this->requireLogin(); $this->requireGestionnaire();
        $id = (int) $id;
        if ($this->lignes->find($id) === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Ligne introuvable']);
            return;
        }
        if ($this->lignes->hasReservations($id)) {
            $this->session->set('flash', 'Impossible : des réservations utilisent cette ligne.');
            $this->app->redirect('/lignes');
            return;
        }
        $this->lignes->delete($id);
        $this->session->set('flash', 'Ligne supprimée.');
        $this->app->redirect('/lignes');
    }

    /** @param array<string,string> $d
     *  @return array<string,string>
     */
    private function validate(array $d): array
    {
        $e = [];
        if ($d['depart'] === '') $e['depart'] = 'Départ obligatoire.';
        if ($d['arrivee'] === '') $e['arrivee'] = 'Arrivée obligatoire.';
        if (!is_numeric($d['prix']) || (float) $d['prix'] <= 0) $e['prix'] = 'Prix > 0 requis.';
        return $e;
    }
}