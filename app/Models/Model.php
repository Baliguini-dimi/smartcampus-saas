<?php
/**
 * SmartCampus — Model de base
 * Accès BDD sécurisé avec PDO, support multi-tenant natif
 */

namespace App\Models;

use PDO;
use PDOException;

abstract class Model
{
    protected PDO    $pdo;
    protected string $table   = '';
    protected string $primary = 'id';

    // Activer l'isolation par tenant automatiquement
    protected bool $tenantScoped = true;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    // ─── CRUD de base ─────────────────────────────────────────────────────────

    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primary} = ?";
        $params = [$id];

        if ($this->tenantScoped && $this->hasTenant()) {
            $sql .= " AND tenant_id = ?";
            $params[] = $this->currentTenantId();
        }

        return $this->fetchOne($sql, $params);
    }

    public function all(int $limit = 50, int $offset = 0): array
    {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];

        if ($this->tenantScoped && $this->hasTenant()) {
            $sql .= " WHERE tenant_id = ?";
            $params[] = $this->currentTenantId();
        }

        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        return $this->fetchAll($sql, $params);
    }

    public function create(array $data): int
    {
        // Injection automatique du tenant_id
        if ($this->tenantScoped && $this->hasTenant()) {
            $data['tenant_id'] = $this->currentTenantId();
        }

        $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');

        $columns      = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));

        $sql  = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');

        $set = [];
        foreach (array_keys($data) as $key) {
            $set[] = "$key = :$key";
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $set)
             . " WHERE {$this->primary} = :__id";

        if ($this->tenantScoped && $this->hasTenant()) {
            $sql .= " AND tenant_id = :__tenant_id";
            $data['__tenant_id'] = $this->currentTenantId();
        }

        $data['__id'] = $id;

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->primary} = ?";
        $params = [$id];

        if ($this->tenantScoped && $this->hasTenant()) {
            $sql .= " AND tenant_id = ?";
            $params[] = $this->currentTenantId();
        }

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function count(string $where = '', array $params = []): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        $conditions = [];

        if ($this->tenantScoped && $this->hasTenant()) {
            $conditions[] = "tenant_id = ?";
            array_unshift($params, $this->currentTenantId());
        }

        if ($where) {
            $conditions[] = $where;
        }

        if ($conditions) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // ─── Requêtes personnalisées ───────────────────────────────────────────────

    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    protected function execute(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    protected function scalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    // ─── Recherche ────────────────────────────────────────────────────────────

    /**
     * Recherche avec pagination
     */
    public function search(
        array $searchColumns,
        string $term,
        int $page = 1,
        int $perPage = 15,
        string $orderBy = 'created_at DESC'
    ): array {
        $offset     = ($page - 1) * $perPage;
        $conditions = [];
        $params     = [];

        if ($this->tenantScoped && $this->hasTenant()) {
            $conditions[] = "tenant_id = ?";
            $params[]     = $this->currentTenantId();
        }

        if (!empty($term)) {
            $searchConds = [];
            foreach ($searchColumns as $col) {
                $searchConds[] = "$col LIKE ?";
                $params[]      = "%$term%";
            }
            $conditions[] = '(' . implode(' OR ', $searchConds) . ')';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Total
        $countSql = "SELECT COUNT(*) FROM {$this->table} $where";
        $total    = (int) $this->scalar($countSql, $params);

        // Données
        $dataSql = "SELECT * FROM {$this->table} $where ORDER BY $orderBy LIMIT ? OFFSET ?";
        $params[] = $perPage;
        $params[] = $offset;
        $data = $this->fetchAll($dataSql, $params);

        return [
            'data'        => $data,
            'total'       => $total,
            'per_page'    => $perPage,
            'page'        => $page,
            'total_pages' => (int) ceil($total / $perPage),
            'has_next'    => ($page * $perPage) < $total,
            'has_prev'    => $page > 1,
        ];
    }

    // ─── Transactions ─────────────────────────────────────────────────────────

    protected function transaction(callable $callback): mixed
    {
        try {
            $this->pdo->beginTransaction();
            $result = $callback($this);
            $this->pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // ─── Multi-tenant ─────────────────────────────────────────────────────────

    private function hasTenant(): bool
    {
        return isset($_SESSION['tenant_id']) && $_SESSION['tenant_id'] > 0;
    }

    private function currentTenantId(): int
    {
        return (int) ($_SESSION['tenant_id'] ?? 0);
    }

    /**
     * Désactiver le scope tenant (pour le Super Admin uniquement)
     */
    public function withoutTenant(): static
    {
        $clone = clone $this;
        $clone->tenantScoped = false;
        return $clone;
    }
}
