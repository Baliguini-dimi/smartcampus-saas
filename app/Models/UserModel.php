<?php

namespace App\Models;

class UserModel extends Model
{
    protected string $table      = 'users';
    protected bool   $tenantScoped = false; // géré manuellement ici

    // ─── Recherche ────────────────────────────────────────────────────────────

    public function findByEmail(string $email, ?int $tenantId = null): ?array
    {
        $sql    = "SELECT * FROM users WHERE email = ? AND status != 'deleted'";
        $params = [$email];

        if ($tenantId !== null) {
            $sql    .= " AND (tenant_id = ? OR tenant_id IS NULL)";
            $params[] = $tenantId;
        }

        $sql .= " LIMIT 1";
        return $this->fetchOne($sql, $params);
    }

    public function findByResetToken(string $token): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM users
             WHERE reset_token = ?
               AND reset_expires_at > NOW()
               AND status != 'deleted'
             LIMIT 1",
            [$token]
        );
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM users WHERE id = ? AND status != 'deleted' LIMIT 1",
            [$id]
        );
    }

    public function emailExists(string $email, int $tenantId, ?int $excludeId = null): bool
    {
        $sql    = "SELECT id FROM users WHERE email = ? AND tenant_id = ? AND status != 'deleted'";
        $params = [$email, $tenantId];

        if ($excludeId) {
            $sql    .= " AND id != ?";
            $params[] = $excludeId;
        }

        return (bool) $this->fetchOne($sql, $params);
    }

    // ─── Création ─────────────────────────────────────────────────────────────

    public function createUser(array $data): int
    {
        // Hachage du mot de passe si fourni en clair
        if (isset($data['password']) && !str_starts_with($data['password'], '$2y$')) {
            $data['password'] = password_hash(
                $data['password'],
                PASSWORD_BCRYPT,
                ['cost' => (int) env('BCRYPT_ROUNDS', 12)]
            );
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        return $this->create($data);
    }

    // ─── Mise à jour ──────────────────────────────────────────────────────────

    public function updateLastLogin(int $id): void
    {
        $this->execute(
            "UPDATE users SET last_login_at = NOW(), login_count = login_count + 1, last_ip = ? WHERE id = ?",
            [$_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $id]
        );
    }

    public function setResetToken(int $id, string $token): void
    {
        $this->execute(
            "UPDATE users SET reset_token = ?, reset_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?",
            [$token, $id]
        );
    }

    public function clearResetToken(int $id): void
    {
        $this->execute(
            "UPDATE users SET reset_token = NULL, reset_expires_at = NULL WHERE id = ?",
            [$id]
        );
    }

    public function updatePassword(int $id, string $newPassword): void
    {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->execute(
            "UPDATE users SET password = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ?",
            [$hash, $id]
        );
    }

    public function updateStreak(int $id): void
    {
        $user = $this->findById($id);
        if (!$user) return;

        $lastActivity = $user['last_activity_at'];
        $today        = date('Y-m-d');
        $yesterday    = date('Y-m-d', strtotime('-1 day'));

        if ($lastActivity === $today) return; // Déjà mis à jour aujourd'hui

        $newStreak = ($lastActivity === $yesterday)
            ? ($user['streak_days'] + 1)
            : 1; // Reset si pas hier

        $this->execute(
            "UPDATE users SET streak_days = ?, last_activity_at = ? WHERE id = ?",
            [$newStreak, $today, $id]
        );
    }

    public function addXP(int $id, int $amount, string $reason): void
    {
        $this->execute(
            "UPDATE users SET xp_points = xp_points + ? WHERE id = ?",
            [$amount, $id]
        );

        $tenantId = (int) ($_SESSION['tenant_id'] ?? 0);
        if ($tenantId) {
            $this->execute(
                "INSERT INTO xp_transactions (tenant_id, user_id, amount, reason, created_at)
                 VALUES (?, ?, ?, ?, NOW())",
                [$tenantId, $id, $amount, $reason]
            );
        }
    }

    // ─── Listage tenant ────────────────────────────────────────────────────────

    public function getByTenant(int $tenantId, string $role = '', int $limit = 50, int $offset = 0): array
    {
        $sql    = "SELECT * FROM users WHERE tenant_id = ? AND status != 'deleted'";
        $params = [$tenantId];

        if ($role) {
            $sql    .= " AND role = ?";
            $params[] = $role;
        }

        $sql    .= " ORDER BY first_name ASC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        return $this->fetchAll($sql, $params);
    }

    public function getAllForSelect(int $tenantId, ?string $excludeRole = null): array
    {
        $sql    = "SELECT id, first_name, last_name, role, avatar FROM users
                   WHERE tenant_id = ? AND status = 'active'";
        $params = [$tenantId];

        if ($excludeRole) {
            $sql    .= " AND role != ?";
            $params[] = $excludeRole;
        }

        $sql .= " ORDER BY first_name, last_name";
        return $this->fetchAll($sql, $params);
    }

    // ─── Vérification ─────────────────────────────────────────────────────────

    public function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
    }
}
