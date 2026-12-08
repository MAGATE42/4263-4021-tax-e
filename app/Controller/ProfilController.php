<?php

namespace App\Controller;

use App\Model\User;
use flight\Engine;
use flight\Session;

class ProfilController
{
    public function __construct(
        private Engine $app,
        private User $users,
        private Session $session
    ) {}

    private function requireLogin(): bool
    {
        $userId = $this->session->get('user_id');
        if ($userId === null) {
            $this->app->redirect('/login');
            return false;
        }
        $user = $this->users->find((int) $userId);
        if ($user === null) {
            $this->session->clear();
            $this->app->redirect('/login');
            return false;
        }
        $this->session->set('role', $user['role']);
        $this->session->set('email', $user['email']);
        return true;
    }

    public function index(): void
    {
        if (!$this->requireLogin()) return;
        $id = $this->session->get('user_id');
        $user = $this->users->find((int) $id);
        $this->app->render('profil/index', [
            'user' => $user,
            'flash' => $this->session->get('flash'),
            'error' => $this->session->get('error'),
        ]);
        $this->session->delete('flash');
        $this->session->delete('error');
    }

    public function updateInfos(): void
    {
        if (!$this->requireLogin()) return;
        $id = (int) $this->session->get('user_id');
        $email = trim((string) ($this->app->request()->data['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->session->set('error', 'E-mail invalide.');
            $this->app->redirect('/profil'); return;
        }
        if ($this->users->emailInUse($email, $id)) {
            $this->session->set('error', 'Cet e-mail est déjà utilisé.');
            $this->app->redirect('/profil'); return;
        }
        $this->users->updateProfile($id, $email);
        $this->session->set('email', $email);
        $this->session->set('flash', 'Profil mis à jour.');
        $this->app->redirect('/profil');
    }

    public function updatePassword(): void
    {
        if (!$this->requireLogin()) return;
        $id = (int) $this->session->get('user_id');
        $current = (string) ($this->app->request()->data['current'] ?? '');
        $new = (string) ($this->app->request()->data['new'] ?? '');
        $user = $this->users->find($id);
        if ($user === null || !password_verify($current, $user['password_hash'])) {
            $this->session->set('error', 'Mot de passe actuel incorrect.');
            $this->app->redirect('/profil'); return;
        }
        if (strlen($new) < 8) {
            $this->session->set('error', 'Nouveau mot de passe : 8 caractères minimum.');
            $this->app->redirect('/profil'); return;
        }
        $this->users->updatePassword($id, password_hash($new, PASSWORD_DEFAULT));
        $this->session->set('flash', 'Mot de passe changé.');
        $this->app->redirect('/profil');
    }
}