<?php

namespace App\Controller;

use App\Model\User;
use flight\Engine;
use flight\Session;

class AuthController
{
    public function __construct(
        private Engine $app,
        private User $users,
        private Session $session
    ) {}

    public function loginForm(): void
    {
        if ($this->session->get('user_id') !== null) {
            $this->app->redirect('/clients');
            return;
        }
        $this->app->render('auth/login', [
            'error' => null,
            'email' => '',
            'flash' => $this->session->get('flash'),
        ]);
        $this->session->delete('flash');
    }

    public function login(): void
    {
        if ($this->session->get('user_id') !== null) {
            $this->app->redirect('/clients');
            return;
        }
        $email = trim((string) ($this->app->request()->data['email'] ?? ''));
        $password = (string) ($this->app->request()->data['password'] ?? '');

        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            $this->app->render('auth/login', [
                'error' => 'Identifiants incorrects.',
                'email' => $email,
            ]);
            return;
        }

        $this->session->regenerate(true);
        $this->session->set('user_id', (int) $user['id']);
        $this->session->set('role', $user['role']);
        $this->session->set('email', $user['email']);
        $this->app->redirect('/clients');
    }

    public function registerForm(): void
    {
        if ($this->session->get('user_id') !== null) {
            $this->app->redirect('/clients');
            return;
        }
        $this->app->render('auth/register', ['errors' => [], 'data' => []]);
    }

    public function register(): void
    {
        if ($this->session->get('user_id') !== null) {
            $this->app->redirect('/clients');
            return;
        }
        $email = trim((string) ($this->app->request()->data['email'] ?? ''));
        $password = (string) ($this->app->request()->data['password'] ?? '');
        $confirm = (string) ($this->app->request()->data['password_confirm'] ?? '');

        $errors = [];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-mail invalide.';
        } elseif ($this->users->emailExists($email)) {
            $errors['email'] = 'Cet e-mail est déjà utilisé.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Mot de passe : 8 caractères minimum.';
        }
        if ($password !== $confirm) {
            $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->app->render('auth/register', [
                'errors' => $errors,
                'data' => ['email' => $email],
            ]);
            return;
        }

        $this->users->create($email, password_hash($password, PASSWORD_DEFAULT));
        $this->session->set('flash', 'Compte créé. Vous pouvez maintenant vous connecter.');
        $this->app->redirect('/login');
    }

    public function logout(): void
    {
        $this->session->clear();
        $this->app->redirect('/login');
    }
}