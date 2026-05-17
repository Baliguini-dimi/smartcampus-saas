<?php

namespace App\Models;

class TenantModel extends Model
{
    protected string $table       = 'tenants';
    protected bool   $tenantScoped = false;

    public function findBySlug(string $slug): ?array
    {
        return $this->fetchOne(
            "SELECT t.*, p.max_students, p.max_courses, p.max_professors, p.max_ai_calls, p.features, p.label as plan_label
             FROM tenants t
             JOIN plans p ON t.plan_id = p.id
             WHERE t.slug = ? LIMIT 1",
            [$slug]
        );
    }

    public function findById(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT t.*, p.max_students, p.max_courses, p.max_professors, p.max_ai_calls, p.features, p.label as plan_label
             FROM tenants t
             JOIN plans p ON t.plan_id = p.id
             WHERE t.id = ? LIMIT 1",
            [$id]
        );
    }

    public function isActive(int $id): bool
    {
        $tenant = $this->fetchOne(
            "SELECT status FROM tenants WHERE id = ? LIMIT 1",
            [$id]
        );
        return in_array($tenant['status'] ?? '', ['active', 'trial']);
    }

    public function isTrial(int $id): bool
    {
        $tenant = $this->fetchOne(
            "SELECT status, trial_ends_at FROM tenants WHERE id = ? LIMIT 1",
            [$id]
        );
        return $tenant['status'] === 'trial' && strtotime($tenant['trial_ends_at']) > time();
    }

    public function incrementAiCalls(int $id): void
    {
        $this->execute(
            "UPDATE tenants SET ai_calls_used = ai_calls_used + 1 WHERE id = ?",
            [$id]
        );
    }

    public function canUseAI(int $id): bool
    {
        $data = $this->fetchOne(
            "SELECT t.ai_calls_used, p.max_ai_calls
             FROM tenants t JOIN plans p ON t.plan_id = p.id
             WHERE t.id = ?",
            [$id]
        );
        if (!$data) return false;
        return $data['ai_calls_used'] < $data['max_ai_calls'];
    }

    public function getStats(int $id): array
    {
        $students = $this->scalar(
            "SELECT COUNT(*) FROM students WHERE tenant_id = ?", [$id]
        );
        $professors = $this->scalar(
            "SELECT COUNT(*) FROM professors WHERE tenant_id = ?", [$id]
        );
        $courses = $this->scalar(
            "SELECT COUNT(*) FROM courses WHERE tenant_id = ?", [$id]
        );
        $messages = $this->scalar(
            "SELECT COUNT(*) FROM messages WHERE tenant_id = ? AND is_read = 0", [$id]
        );

        return compact('students', 'professors', 'courses', 'messages');
    }

    public function getAllWithStats(): array
    {
        return $this->fetchAll(
            "SELECT t.*,
                p.label as plan_label, p.name as plan_name,
                (SELECT COUNT(*) FROM users WHERE tenant_id = t.id AND role = 'student') as student_count,
                (SELECT COUNT(*) FROM users WHERE tenant_id = t.id AND role = 'professor') as professor_count,
                (SELECT COUNT(*) FROM courses WHERE tenant_id = t.id) as course_count
             FROM tenants t
             JOIN plans p ON t.plan_id = p.id
             ORDER BY t.created_at DESC"
        );
    }

    public function createTenant(array $data): int
    {
        $data['trial_ends_at'] = date('Y-m-d', strtotime('+30 days'));
        $data['status']        = 'trial';
        $data['plan_id']       = 1;
        $data['created_at']    = date('Y-m-d H:i:s');

        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['name']);
        }

        return $this->create($data);
    }

    public function suspend(int $id): void
    {
        $this->execute("UPDATE tenants SET status = 'suspended' WHERE id = ?", [$id]);
    }

    public function activate(int $id): void
    {
        $this->execute("UPDATE tenants SET status = 'active' WHERE id = ?", [$id]);
    }

    private function generateSlug(string $name): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        $base = $slug;
        $i    = 1;

        while ($this->fetchOne("SELECT id FROM tenants WHERE slug = ?", [$slug])) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
