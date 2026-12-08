<?php

namespace App\Controller;

use App\Model\User;
use flight\Engine;
use flight\Session;

class AdminUserController
{
    public function __construct(
        private Engine $app,
        private User $users,
        private Session $session
    ) {}

    private function requireAdmin(): bool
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
        if ($this->session->get('role') !== 'administrateur') {
            $this->app->response()->status(403);
            $this->app->render('errors/403', ['message' => 'Réservé aux administrateurs.']);
            return false;
        }
        return true;
    }

    public function index(): void
    {
        if (!$this->requireAdmin()) return;
        $this->app->render('admin/users', [
            'users' => $this->users->all(),
            'flash' => $this->session->get('flash'),
            'error' => $this->session->get('error'),
            'currentId' => (int) $this->session->get('user_id'),
        ]);
        $this->session->delete('flash');
        $this->session->delete('error');
    }

    /** @param int|string $id */
    public function updateRole($id): void
    {
        if (!$this->requireAdmin()) return;
        $id = (int) $id;
        if ($id === (int) $this->session->get('user_id')) {
            $this->app->response()->status(403);
            $this->app->render('errors/403', ['message' => 'Vous ne pouvez pas modifier votre propre rôle.']);
            return;
        }
        $role = (string) ($this->app->request()->data['role'] ?? '');
        if (!in_array($role, ['utilisateur','gestionnaire','administrateur'], true)) {
            $this->session->set('error', 'Rôle invalide.');
            $this->app->redirect('/admin/utilisateurs'); return;
        }
        $target = $this->users->find($id);
        if ($target === null) {
            $this->session->set('error', 'Utilisateur introuvable.');
            $this->app->redirect('/admin/utilisateurs'); return;
        }
        if ($target['role'] === 'administrateur' && $role !== 'administrateur'
            && $this->users->countAdmins() <= 1) {
            $this->session->set('error', 'Impossible : dernier administrateur.');
            $this->app->redirect('/admin/utilisateurs'); return;
        }
        $this->users->updateRole($id, $role);
        $this->session->set('flash', 'Rôle modifié.');
        $this->app->redirect('/admin/utilisateurs');
    }

    public function trash(): void
    {
        if (!$this->requireAdmin()) return;
        $this->app->render('admin/trash', [
            'users' => $this->users->trash(),
            'flash' => $this->session->get('flash'),
            'error' => $this->session->get('error'),
        ]);
        $this->session->delete('flash');
        $this->session->delete('error');
    }

    /** @param int|string $id */
    public function moveToTrash($id): void
    {
        if (!$this->requireAdmin()) return;
        $id = (int) $id;
        if ($id === (int) $this->session->get('user_id')) {
            $this->app->response()->status(403);
            $this->app->render('errors/403', ['message' => 'Vous ne pouvez pas supprimer votre propre compte.']);
            return;
        }
        $target = $this->users->find($id);
        if ($target === null) {
            $this->session->set('error', 'Utilisateur introuvable.');
            $this->app->redirect('/admin/utilisateurs');
            return;
        }
        if ($target['role'] === 'administrateur' && $this->users->countAdmins() <= 1) {
            $this->session->set('error', 'Impossible : dernier administrateur.');
            $this->app->redirect('/admin/utilisateurs');
            return;
        }
        $this->users->moveToTrash($id);
        $this->session->set('flash', 'Utilisateur déplacé dans la corbeille.');
        $this->app->redirect('/admin/utilisateurs');
    }

    /** @param int|string $id */
    public function restore($id): void
    {
        if (!$this->requireAdmin()) return;
        $id = (int) $id;
        $this->users->restore($id);
        $this->session->set('flash', 'Utilisateur restauré.');
        $this->app->redirect('/admin/corbeille');
    }

    /** @param int|string $id */
    public function forceDelete($id): void
    {
        if (!$this->requireAdmin()) return;
        $id = (int) $id;
        $this->users->forceDelete($id);
        $this->session->set('flash', 'Utilisateur supprimé définitivement.');
        $this->app->redirect('/admin/corbeille');
    }
}