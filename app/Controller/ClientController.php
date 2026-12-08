<?php

namespace App\Controller;

use App\Model\Client;
use flight\Engine;
use flight\Session;

class ClientController
{
    public function __construct(
        private Engine $app,
        private Client $clients,
        private Session $session
    ) {}

    // private function requireLogin(): void
    // {
    //     if ($this->session->get('user_id') === null) {
    //         $this->app->redirect('/login');
    //         exit;
    //     }
    // }

    public function index(): void
    {
        // $this->requireLogin();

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
        $this->session->clear('flash');
    }

    public function show(int $id): void
    {
        // $this->requireLogin();
        $client = $this->clients->find($id);
        if ($client === null) {
            $this->app->render('errors/404', ['message' => 'Client introuvable']);
            return;
        }
        $this->app->render('clients/show', ['client' => $client]);
    }

    public function create(): void
    {
        // $this->requireLogin();
        $this->app->render('clients/form', ['client' => null, 'errors' => []]);
    }

    public function store(): void
    {
        // $this->requireLogin();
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

    public function edit(int $id): void
    {
        // $this->requireLogin();
        $client = $this->clients->find($id);
        if ($client === null) {
            $this->app->render('errors/404', ['message' => 'Client introuvable']);
            return;
        }
        $this->app->render('clients/form', ['client' => $client, 'errors' => []]);
    }

    public function update(int $id): void
    {
        // $this->requireLogin();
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

    public function delete(int $id): void
    {
        // $this->requireLogin();
        if ($this->clients->hasReservations($id)) {
            $this->session->set('flash', 'Impossible : ce client a des réservations.');
            $this->app->redirect('/clients');
            return;
        }
        $this->clients->delete($id);
        $this->session->set('flash', 'Client supprimé.');
        $this->app->redirect('/clients');
    }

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