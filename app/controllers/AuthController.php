<?php

class AuthController extends Controller
{
    public function loginAction(): void
    {
        if (current_user()) {
            $this->redirect('dashboard');
        }
        if ((new User())->count() === 0) {
            $this->redirect('auth/setup');
        }
        $error = null;
        if ($this->isPost()) {
            $email = trim((string) $this->post('email'));
            $user = (new User())->findByEmail($email);
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
            $fails = (int) ($_SESSION['login_fails'] ?? 0);
            if ($fails >= 5 && time() - ($_SESSION['login_last'] ?? 0) < 300) {
                $error = 'Trop de tentatives. Réessayez dans quelques minutes.';
            } elseif ($user && $user['actif'] && password_verify((string) $this->post('password'), $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => (int) $user['id'], 'nom' => $user['nom'], 'prenom' => $user['prenom'], 'email' => $user['email'], 'role' => $user['role']];
                unset($_SESSION['login_fails']);
                Logger::log('auth', 'connexion', $email);
                NotificationService::sync((int) $user['id']);
                $this->redirect('dashboard');
            } else {
                $_SESSION['login_fails'] = $fails + 1;
                $_SESSION['login_last'] = time();
                Logger::log('auth', 'échec connexion', "$email ($ip)");
                $error = 'Identifiants invalides.';
            }
        }
        $this->render('auth/login', ['error' => $error], 'auth');
    }

    public function setupAction(): void
    {
        if ((new User())->count() > 0) {
            $this->redirect('auth/login');
        }
        $errors = [];
        if ($this->isPost()) {
            $nom = trim((string) $this->post('nom'));
            $email = trim((string) $this->post('email'));
            $pass = (string) $this->post('password');
            if ($nom === '') {
                $errors[] = 'Nom obligatoire.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email invalide.';
            }
            if (strlen($pass) < 8) {
                $errors[] = 'Mot de passe : 8 caractères minimum.';
            }
            if (!$errors) {
                (new User())->insert([
                    'nom' => $nom, 'prenom' => trim((string) $this->post('prenom')) ?: null, 'email' => $email,
                    'password' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'admin', 'actif' => 1,
                ]);
                flash('success', 'Compte administrateur créé. Vous pouvez vous connecter.');
                $this->redirect('auth/login');
            }
        }
        $this->render('auth/setup', ['errors' => $errors], 'auth');
    }

    public function logoutAction(): void
    {
        if (!$this->isPost()) {
            $this->redirect('dashboard');
        }
        Logger::log('auth', 'déconnexion', current_user()['email'] ?? '');
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('info', 'Vous êtes déconnecté.');
        $this->redirect('auth/login');
    }
}
