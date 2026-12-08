<?php

namespace App\Controller;

use App\Model\Client;
use App\Model\User;
use flight\Engine;
use flight\Session;

class ClientController
{
    public function __construct(
        private Engine $app,
        private Client $clients,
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

    public function index(): void
    {
        $this->requireLogin();

        $page = max(1, (int) ($this->app->request()->query['page'] ?? 1));
        $search = trim((string) ($this->app->request()->query['q'] ?? ''));
        $perPage = 10;
        $total = $this->clients->count($search);
        $pages = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;

        $this->app->render('clients/index', [
            'clients' => $this->clients->paginate($perPage, $offset, $search),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
            'flash' => $this->session->get('flash'),
        ]);
        $this->session->delete('flash');
    }

    /** @param int|string $id */
    public function show($id): void
    {
        $this->requireLogin();
        $id = (int) $id;
        $client = $this->clients->find($id);
        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Client introuvable']);
            return;
        }
        $this->app->render('clients/show', ['client' => $client]);
    }

    public function create(): void
    {
        $this->requireLogin();
        $this->app->render('clients/form', ['client' => null, 'errors' => []]);
    }

    public function store(): void
    {
        $this->requireLogin();
        $data = [
            'nom' => trim((string) ($this->app->request()->data['nom'] ?? '')),
            'telephone' => trim((string) ($this->app->request()->data['telephone'] ?? '')),
            'email' => trim((string) ($this->app->request()->data['email'] ?? '')),
        ];
        $errors = $this->validate($data);
        if ($errors !== []) {
            $this->app->render('clients/form', ['client' => $data, 'errors' => $errors]);
            return;
        }
        $this->clients->create($data);
        $this->session->set('flash', 'Client créé avec succès.');
        $this->app->redirect('/clients');
    }

    /** @param int|string $id */
    public function edit($id): void
    {
        $this->requireLogin();
        $id = (int) $id;
        $client = $this->clients->find($id);
        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Client introuvable']);
            return;
        }
        $this->app->render('clients/form', ['client' => $client, 'errors' => []]);
    }

    /** @param int|string $id */
    public function update($id): void
    {
        $this->requireLogin();
        $id = (int) $id;
        if ($this->clients->find($id) === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Client introuvable']);
            return;
        }
        $data = [
            'nom' => trim((string) ($this->app->request()->data['nom'] ?? '')),
            'telephone' => trim((string) ($this->app->request()->data['telephone'] ?? '')),
            'email' => trim((string) ($this->app->request()->data['email'] ?? '')),
        ];
        $errors = $this->validate($data);
        if ($errors !== []) {
            $data['id'] = $id;
            $this->app->render('clients/form', ['client' => $data, 'errors' => $errors]);
            return;
        }
        $this->clients->update($id, $data);
        $this->session->set('flash', 'Client modifié.');
        $this->app->redirect('/clients');
    }

    /** @param int|string $id */
    public function delete($id): void
    {
        $this->requireLogin();
        $id = (int) $id;
        if ($this->clients->hasReservations($id)) {
            $this->session->set('flash', 'Impossible : ce client a des réservations.');
            $this->app->redirect('/clients');
            return;
        }
        if ($this->clients->find($id) === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Client introuvable']);
            return;
        }
        $this->clients->delete($id);
        $this->session->set('flash', 'Client supprimé.');
        $this->app->redirect('/clients');
    }

    /** @param array<string,string> $data
     *  @return array<string,string>
     */
    private function validate(array $data): array
    {
        $errors = [];
        if ($data['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }
        if ($data['telephone'] === '') {
            $errors['telephone'] = 'Le téléphone est obligatoire.';
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail invalide.';
        }
        return $errors;
    }
}
