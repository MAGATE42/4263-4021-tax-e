<?php

namespace App\Controller;

use App\Model\Client;
use App\Model\Reservation;
use App\Model\User;
use flight\Engine;
use flight\Session;

class DashboardController
{
    public function __construct(
        private Engine $app,
        private Reservation $reservations,
        private Client $clients,
        private User $users,
        private Session $session
    ) {}

    public function index(): void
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
        $this->app->render('dashboard/index', [
            'nbReservations' => $this->reservations->total(),
            'ca' => $this->reservations->chiffreAffaires(),
            'nbClients' => $this->clients->count(),
            'popularRoute' => $this->reservations->popularRoute(),
            'recent' => $this->reservations->recent(),
            'week' => $this->reservations->lastWeek(),
        ]);
    }
}
