<?php
/**
 * SmartCampus — Middlewares
 * Auth, Roles, Tenant, Rate Limiting
 */

namespace App\Middleware;

// ─── Interface commune ────────────────────────────────────────────────────────
interface MiddlewareInterface {
    public function handle(): void;
}

// ─── Auth : doit être connecté ────────────────────────────────────────────────
class AuthMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        if (!isset($_SESSION['user'])) {
            flash('error', 'Veuillez vous connecter pour accéder à cette page.');
            redirect(url('auth/login'));
        }

        // Vérifier timeout session (2h)
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > 7200) {
            session_destroy();
            redirect(url('auth/login?expired=1'));
        }
        $_SESSION['last_activity'] = time();
    }
}

// ─── Guest : doit être NON connecté ──────────────────────────────────────────
class GuestMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        if (isset($_SESSION['user'])) {
            redirect(url('dashboard'));
        }
    }
}

// ─── Tenant : détecte et charge le tenant ────────────────────────────────────
class TenantMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        // Super admin bypass
        if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'super_admin') {
            return;
        }

        if (!isset($_SESSION['tenant_id']) || !$_SESSION['tenant_id']) {
            session_destroy();
            redirect(url('auth/login?error=no_tenant'));
        }

        // Vérifier que le tenant est actif
        if (isset($_SESSION['tenant_status']) && $_SESSION['tenant_status'] === 'suspended') {
            session_destroy();
            redirect(url('auth/login?error=suspended'));
        }
    }
}

// ─── Admin : rôle admin ou super_admin ───────────────────────────────────────
class AdminMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, ['admin', 'super_admin'])) {
            flash('error', 'Accès non autorisé.');
            redirect(url('dashboard'));
        }
    }
}

// ─── Super Admin uniquement ───────────────────────────────────────────────────
class SuperAdminMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        if (($_SESSION['user']['role'] ?? '') !== 'super_admin') {
            flash('error', 'Accès réservé au Super Administrateur.');
            redirect(url('dashboard'));
        }
    }
}

// ─── Professor : prof ou admin ────────────────────────────────────────────────
class ProfessorMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, ['professor', 'admin', 'super_admin'])) {
            flash('error', 'Accès réservé aux professeurs et administrateurs.');
            redirect(url('dashboard'));
        }
    }
}

// ─── Rate Limiting ────────────────────────────────────────────────────────────
class ThrottleMiddleware implements MiddlewareInterface
{
    private int $maxAttempts;
    private int $windowMinutes;

    public function __construct(int $maxAttempts = 60, int $windowMinutes = 1)
    {
        $this->maxAttempts   = $maxAttempts;
        $this->windowMinutes = $windowMinutes;
    }

    public function handle(): void
    {
        $ip      = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $route   = $_SERVER['REQUEST_URI'] ?? '/';
        $key     = hash('sha256', $ip . $route);

        try {
            $pdo = \App\Models\Database::getInstance();

            // Nettoyer les anciennes entrées
            $pdo->prepare("DELETE FROM rate_limits WHERE updated_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)")
                ->execute([$this->windowMinutes]);

            // Récupérer ou créer
            $stmt = $pdo->prepare("SELECT * FROM rate_limits WHERE key_hash = ?");
            $stmt->execute([$key]);
            $record = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$record) {
                $pdo->prepare("INSERT INTO rate_limits (key_hash, attempts) VALUES (?, 1)")
                    ->execute([$key]);
                return;
            }

            // Vérifié verrouillage
            if ($record['locked_until'] && strtotime($record['locked_until']) > time()) {
                http_response_code(429);
                header('Retry-After: 60');
                die(json_encode(['error' => 'Trop de requêtes. Réessayez dans 1 minute.']));
            }

            // Incrémenter
            if ($record['attempts'] >= $this->maxAttempts) {
                $pdo->prepare("UPDATE rate_limits SET locked_until = DATE_ADD(NOW(), INTERVAL 1 MINUTE) WHERE key_hash = ?")
                    ->execute([$key]);
                http_response_code(429);
                die(json_encode(['error' => 'Trop de requêtes. Réessayez dans 1 minute.']));
            }

            $pdo->prepare("UPDATE rate_limits SET attempts = attempts + 1 WHERE key_hash = ?")
                ->execute([$key]);

        } catch (\Throwable $e) {
            // Ne pas bloquer si la table n'existe pas encore
            return;
        }
    }
}
