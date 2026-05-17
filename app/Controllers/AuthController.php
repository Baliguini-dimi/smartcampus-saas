<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\TenantModel;

class AuthController extends Controller
{
    private UserModel   $users;
    private TenantModel $tenants;

    public function __construct()
    {
        $this->users   = new UserModel();
        $this->tenants = new TenantModel();
    }

    // ─── Landing page ────────────────────────────────────────────────────────

    public function landing(): void
    {
        if (is_logged_in()) {
            $this->redirect(url('dashboard'));
        }
        $this->view('auth/landing', ['pageTitle' => 'Bienvenue'], 'auth');
    }

    // ─── Formulaire de connexion ──────────────────────────────────────────────

    public function loginForm(): void
    {
        $this->view('auth/login', ['pageTitle' => 'Connexion'], 'auth');
    }

    // ─── Traitement connexion ─────────────────────────────────────────────────

    public function login(): void
    {
        $this->validateCsrf();

        $email    = trim($this->input('email', ''));
        $password = $this->input('password', '');
        $remember = (bool) $this->input('remember');

        // Validation basique
        $errors = $this->validate(
            ['email' => $email, 'password' => $password],
            ['email' => 'required|email', 'password' => 'required|min:6']
        );

        if ($errors) {
            flash('error', array_values($errors)[0]);
            $this->redirect(url('auth/login'));
            return;
        }

        // Rate limiting : 5 tentatives max
        $this->checkLoginRateLimit($email);

        // Chercher l'utilisateur (super_admin sans tenant)
        $user = $this->users->findByEmail($email);

        if (!$user || !$this->users->verifyPassword($password, $user['password'])) {
            $this->incrementLoginAttempts($email);
            flash('error', 'Email ou mot de passe incorrect.');
            $this->redirect(url('auth/login'));
            return;
        }

        // Vérifier le statut
        if ($user['status'] !== 'active') {
            flash('error', 'Votre compte est suspendu ou inactif. Contactez votre administrateur.');
            $this->redirect(url('auth/login'));
            return;
        }

        // Vérifier le tenant (si pas super_admin)
        $tenant = null;
        if ($user['role'] !== 'super_admin') {
            if (!$user['tenant_id']) {
                flash('error', 'Aucun établissement associé à ce compte.');
                $this->redirect(url('auth/login'));
                return;
            }

            $tenant = $this->tenants->findById($user['tenant_id']);

            if (!$tenant || !$this->tenants->isActive($user['tenant_id'])) {
                flash('error', 'L\'établissement associé est suspendu ou inactif. Contactez SmartCampus.');
                $this->redirect(url('auth/login'));
                return;
            }
        }

        // Rehash si nécessaire
        if ($this->users->needsRehash($user['password'])) {
            $this->users->updatePassword($user['id'], $password);
        }

        // Créer la session
        $this->createSession($user, $tenant);

        // Mettre à jour last_login + streak
        $this->users->updateLastLogin($user['id']);
        $this->users->updateStreak($user['id']);

        // XP pour connexion
        $this->users->addXP($user['id'], 5, 'login');

        // Remember me
        if ($remember) {
            $this->setRememberToken($user['id']);
        }

        // Logger
        $this->log('login', 'user', $user['id'], 'Connexion réussie');

        // Redirection selon le rôle
        $this->redirect($this->getRedirectAfterLogin($user['role']));
    }

    // ─── Formulaire inscription ───────────────────────────────────────────────

    public function registerForm(): void
    {
        // Récupérer les tenants actifs pour le select
        $tenants = $this->tenants->fetchAll(
            "SELECT id, name, slug FROM tenants WHERE status IN ('active','trial') ORDER BY name"
        );
        $this->view('auth/register', [
            'pageTitle' => 'Créer un compte',
            'tenants'   => $tenants,
        ], 'auth');
    }

    // ─── Traitement inscription ───────────────────────────────────────────────

    public function register(): void
    {
        $this->validateCsrf();

        $data = [
            'first_name' => trim($this->input('first_name', '')),
            'last_name'  => trim($this->input('last_name', '')),
            'email'      => trim(strtolower($this->input('email', ''))),
            'password'   => $this->input('password', ''),
            'password_confirmation' => $this->input('password_confirmation', ''),
            'tenant_id'  => (int) $this->input('tenant_id', 0),
            'role'       => $this->input('role', 'student'),
        ];

        // Validation
        $errors = $this->validate($data, [
            'first_name' => 'required|max:100',
            'last_name'  => 'required|max:100',
            'email'      => 'required|email|max:255',
            'password'   => 'required|min:8|confirmed',
            'tenant_id'  => 'required|numeric',
        ]);

        if ($errors) {
            flash('error', array_values($errors)[0]);
            $this->redirect(url('auth/register'));
            return;
        }

        // Sécurité : le rôle ne peut être que student ou professor à l'inscription
        // admin et super_admin sont assignés uniquement par un super_admin
        $allowedRoles = ['student', 'professor'];
        if (!in_array($data['role'], $allowedRoles)) {
            $data['role'] = 'student';
        }

        // Vérifier le tenant
        $tenant = $this->tenants->findById($data['tenant_id']);
        if (!$tenant || !$this->tenants->isActive($data['tenant_id'])) {
            flash('error', 'Établissement invalide ou inactif.');
            $this->redirect(url('auth/register'));
            return;
        }

        // Vérifier email unique dans ce tenant
        if ($this->users->emailExists($data['email'], $data['tenant_id'])) {
            flash('error', 'Cette adresse email est déjà utilisée dans cet établissement.');
            $this->redirect(url('auth/register'));
            return;
        }

        // Créer l'utilisateur
        $userId = $this->users->createUser([
            'tenant_id'  => $data['tenant_id'],
            'email'      => $data['email'],
            'password'   => $data['password'],
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'role'       => $data['role'],
            'status'     => 'active',
        ]);

        if (!$userId) {
            flash('error', 'Une erreur est survenue. Veuillez réessayer.');
            $this->redirect(url('auth/register'));
            return;
        }

        // Créer le profil étudiant ou professeur automatiquement
        $this->createProfile($userId, $data['role'], $data['tenant_id']);

        // XP de bienvenue
        $this->users->addXP($userId, 50, 'registration');

        $this->log('register', 'user', $userId, 'Inscription réussie');

        flash('success', 'Compte créé avec succès ! Vous pouvez maintenant vous connecter.');
        $this->redirect(url('auth/login'));
    }

    // ─── Déconnexion ─────────────────────────────────────────────────────────

    public function logout(): void
    {
        $userId = auth_id();
        if ($userId) {
            $this->log('logout', 'user', $userId, 'Déconnexion');
        }

        // Supprimer le cookie remember_me
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/', '', true, true);
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '',
                time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();

        $this->redirect(url('auth/login'));
    }

    // ─── Mot de passe oublié ──────────────────────────────────────────────────

    public function forgotForm(): void
    {
        $this->view('auth/forgot', ['pageTitle' => 'Mot de passe oublié'], 'auth');
    }

    public function forgot(): void
    {
        $this->validateCsrf();

        $email = trim($this->input('email', ''));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Adresse email invalide.');
            $this->redirect(url('auth/forgot'));
            return;
        }

        $user = $this->users->findByEmail($email);

        // Toujours afficher le même message (sécurité anti-enumeration)
        flash('success', 'Si cet email existe, vous recevrez un lien de réinitialisation dans quelques minutes.');

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $this->users->setResetToken($user['id'], $token);

            // Envoyer l'email (service Email)
            $resetLink = url("auth/reset/$token");
            $this->sendResetEmail($user, $resetLink);

            $this->log('forgot_password', 'user', $user['id'], 'Demande reset password');
        }

        $this->redirect(url('auth/forgot'));
    }

    // ─── Réinitialisation mot de passe ────────────────────────────────────────

    public function resetForm(string $token): void
    {
        $user = $this->users->findByResetToken($token);

        if (!$user) {
            flash('error', 'Ce lien est invalide ou a expiré.');
            $this->redirect(url('auth/forgot'));
            return;
        }

        $this->view('auth/reset', [
            'pageTitle' => 'Nouveau mot de passe',
            'token'     => $token,
        ], 'auth');
    }

    public function reset(string $token): void
    {
        $this->validateCsrf();

        $user = $this->users->findByResetToken($token);

        if (!$user) {
            flash('error', 'Ce lien est invalide ou a expiré.');
            $this->redirect(url('auth/forgot'));
            return;
        }

        $password = $this->input('password', '');
        $confirm  = $this->input('password_confirmation', '');

        $errors = $this->validate(
            ['password' => $password, 'password_confirmation' => $confirm],
            ['password' => 'required|min:8|confirmed']
        );

        if ($errors) {
            flash('error', array_values($errors)[0]);
            $this->redirect(url("auth/reset/$token"));
            return;
        }

        $this->users->updatePassword($user['id'], $password);
        $this->log('password_reset', 'user', $user['id'], 'Mot de passe réinitialisé');

        flash('success', 'Mot de passe modifié avec succès. Connectez-vous.');
        $this->redirect(url('auth/login'));
    }

    // ─── Helpers privés ───────────────────────────────────────────────────────

    private function createSession(array $user, ?array $tenant): void
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'         => $user['id'],
            'email'      => $user['email'],
            'first_name' => $user['first_name'],
            'last_name'  => $user['last_name'],
            'role'       => $user['role'],
            'avatar'     => $user['avatar'] ?? null,
            'xp_points'  => $user['xp_points'] ?? 0,
            'level'      => $user['level'] ?? 1,
        ];

        $_SESSION['tenant_id']     = $tenant['id'] ?? null;
        $_SESSION['tenant_name']   = $tenant['name'] ?? 'SmartCampus';
        $_SESSION['tenant_status'] = $tenant['status'] ?? 'active';
        $_SESSION['last_activity'] = time();
    }

    private function createProfile(int $userId, string $role, int $tenantId): void
    {
        $db = \App\Models\Database::getInstance();

        if ($role === 'student') {
            $count = (int) $db->query("SELECT COUNT(*) FROM students WHERE tenant_id = $tenantId")->fetchColumn();
            $matricule = 'MAT' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
            $db->prepare(
                "INSERT INTO students (tenant_id, user_id, matricule, enrollment_date, status, created_at)
                 VALUES (?, ?, ?, ?, 'active', NOW())"
            )->execute([$tenantId, $userId, $matricule, date('Y-m-d')]);

        } elseif ($role === 'professor') {
            $count = (int) $db->query("SELECT COUNT(*) FROM professors WHERE tenant_id = $tenantId")->fetchColumn();
            $employeeId = 'PROF' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
            $db->prepare(
                "INSERT INTO professors (tenant_id, user_id, employee_id, hire_date, status, created_at)
                 VALUES (?, ?, ?, ?, 'active', NOW())"
            )->execute([$tenantId, $userId, $employeeId, date('Y-m-d')]);
        }
    }

    private function getRedirectAfterLogin(string $role): string
    {
        return match($role) {
            'super_admin' => url('super'),
            'admin'       => url('dashboard'),
            'professor'   => url('dashboard'),
            'student'     => url('dashboard'),
            default       => url('dashboard'),
        };
    }

    private function checkLoginRateLimit(string $email): void
    {
        $key    = hash('sha256', 'login:' . $email . ':' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $max    = (int) env('RATE_LIMIT_LOGIN', 5);
        $window = (int) env('RATE_LIMIT_WINDOW', 15);

        try {
            $db = \App\Models\Database::getInstance();
            $stmt = $db->prepare("SELECT attempts, locked_until FROM rate_limits WHERE key_hash = ?");
            $stmt->execute([$key]);
            $record = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($record && $record['locked_until'] && strtotime($record['locked_until']) > time()) {
                flash('error', "Trop de tentatives. Réessayez dans $window minutes.");
                $this->redirect(url('auth/login'));
                exit;
            }
        } catch (\Throwable) {
            // Ignorer si table pas encore créée
        }
    }

    private function incrementLoginAttempts(string $email): void
    {
        $key = hash('sha256', 'login:' . $email . ':' . ($_SERVER['REMOTE_ADDR'] ?? ''));
        $max = (int) env('RATE_LIMIT_LOGIN', 5);

        try {
            $db = \App\Models\Database::getInstance();
            $stmt = $db->prepare("SELECT id, attempts FROM rate_limits WHERE key_hash = ?");
            $stmt->execute([$key]);
            $record = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$record) {
                $db->prepare("INSERT INTO rate_limits (key_hash, attempts) VALUES (?, 1)")->execute([$key]);
            } else {
                $newAttempts = $record['attempts'] + 1;
                if ($newAttempts >= $max) {
                    $db->prepare("UPDATE rate_limits SET attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE key_hash = ?")
                       ->execute([$newAttempts, $key]);
                } else {
                    $db->prepare("UPDATE rate_limits SET attempts = ? WHERE key_hash = ?")
                       ->execute([$newAttempts, $key]);
                }
            }
        } catch (\Throwable) {}
    }

    private function setRememberToken(int $userId): void
    {
        $token = bin2hex(random_bytes(32));
        $this->users->execute(
            "UPDATE users SET remember_token = ? WHERE id = ?",
            [$token, $userId]
        );
        setcookie('remember_token', $token, time() + (30 * 86400), '/', '', true, true);
    }

    private function sendResetEmail(array $user, string $link): void
    {
        // Sera implémenté avec PHPMailer au Sprint Email
        // Pour l'instant : log dans le fichier
        $msg = "[" . date('Y-m-d H:i:s') . "] Reset password pour {$user['email']} : $link\n";
        @file_put_contents(ROOT . '/storage/logs/reset_links.log', $msg, FILE_APPEND);
    }

    private function log(string $action, string $subject, int $subjectId, string $description): void
    {
        try {
            $db = \App\Models\Database::getInstance();
            $db->prepare(
                "INSERT INTO activity_logs (tenant_id, user_id, action, subject, subject_id, description, ip_address, user_agent, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())"
            )->execute([
                $_SESSION['tenant_id'] ?? null,
                $subjectId,
                $action,
                $subject,
                $subjectId,
                $description,
                $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]);
        } catch (\Throwable) {}
    }
}
