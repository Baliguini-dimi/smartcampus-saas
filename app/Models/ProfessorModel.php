<?php

namespace App\Models;

class ProfessorModel extends Model
{
    protected string $table       = 'professors';
    protected bool   $tenantScoped = true;

    // ─── Lecture ──────────────────────────────────────────────────────────────

    public function findWithUser(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT p.*, u.first_name, u.last_name, u.email, u.phone,
                    u.avatar, u.status as user_status, u.last_login_at,
                    u.xp_points, u.created_at as user_created_at,
                    (SELECT COUNT(*) FROM courses c WHERE c.professor_id = p.id AND c.tenant_id = p.tenant_id) as course_count,
                    (SELECT COUNT(DISTINCT e.student_id) FROM enrollments e
                     JOIN courses c ON e.course_id = c.id
                     WHERE c.professor_id = p.id AND c.tenant_id = p.tenant_id) as student_count
             FROM professors p
             JOIN users u ON p.user_id = u.id
             WHERE p.id = ? AND p.tenant_id = ?",
            [$id, tenant_id()]
        );
    }

    public function findByUserId(int $userId): ?array
    {
        return $this->fetchOne(
            "SELECT p.*, u.first_name, u.last_name, u.email, u.avatar
             FROM professors p
             JOIN users u ON p.user_id = u.id
             WHERE p.user_id = ? AND p.tenant_id = ?",
            [$userId, tenant_id()]
        );
    }

    /**
     * Liste paginée avec recherche et filtres
     */
    public function list(
        string $search  = '',
        string $dept    = '',
        string $status  = '',
        int    $page    = 1,
        int    $perPage = 15
    ): array {
        $tenantId = tenant_id();
        $where    = ["p.tenant_id = $tenantId", "u.status != 'deleted'"];
        $params   = [];

        if ($search) {
            $where[]  = "(u.first_name LIKE ? OR u.last_name LIKE ? OR p.employee_id LIKE ? OR u.email LIKE ? OR p.specialization LIKE ?)";
            $s        = "%$search%";
            $params   = array_merge($params, [$s, $s, $s, $s, $s]);
        }
        if ($dept)   { $where[] = "p.department = ?"; $params[] = $dept; }
        if ($status) { $where[] = "p.status = ?";     $params[] = $status; }

        $whereStr = 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->scalar(
            "SELECT COUNT(*) FROM professors p JOIN users u ON p.user_id = u.id $whereStr",
            $params
        );

        $data = $this->fetchAll(
            "SELECT p.*, u.first_name, u.last_name, u.email, u.avatar,
                    u.status as user_status, u.last_login_at,
                    (SELECT COUNT(*) FROM courses c WHERE c.professor_id = p.id AND c.status = 'active') as active_courses,
                    (SELECT COUNT(DISTINCT e.student_id) FROM enrollments e
                     JOIN courses c ON e.course_id = c.id
                     WHERE c.professor_id = p.id) as total_students
             FROM professors p
             JOIN users u ON p.user_id = u.id
             $whereStr
             ORDER BY u.last_name ASC, u.first_name ASC
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, ($page - 1) * $perPage])
        );

        return [
            'data'        => $data,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
            'has_next'    => ($page * $perPage) < $total,
            'has_prev'    => $page > 1,
        ];
    }

    /**
     * Cours d'un professeur avec statistiques
     */
    public function getCourses(int $professorId): array
    {
        return $this->fetchAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as enrolled_count,
                    (SELECT AVG(g.average_score) FROM grades g WHERE g.course_id = c.id AND g.average_score IS NOT NULL) as avg_grade,
                    (SELECT COUNT(*) FROM quizzes q WHERE q.course_id = c.id) as quiz_count
             FROM courses c
             WHERE c.professor_id = ? AND c.tenant_id = ?
             ORDER BY c.semester ASC, c.code ASC",
            [$professorId, tenant_id()]
        );
    }

    /**
     * Statistiques d'un professeur
     */
    public function getStats(int $professorId): array
    {
        $courses = $this->getCourses($professorId);

        $totalStudents = 0;
        $totalGrades   = 0;
        $sumAvg        = 0;
        $countAvg      = 0;

        foreach ($courses as $c) {
            $totalStudents += (int) $c['enrolled_count'];
            if ($c['avg_grade'] !== null) {
                $sumAvg   += (float) $c['avg_grade'];
                $countAvg++;
            }
        }

        $pendingGrades = (int) $this->scalar(
            "SELECT COUNT(*) FROM enrollments e
             JOIN courses c ON e.course_id = c.id
             LEFT JOIN grades g ON g.enrollment_id = e.id
             WHERE c.professor_id = ? AND c.tenant_id = ? AND g.id IS NULL",
            [$professorId, tenant_id()]
        );

        return [
            'total_courses'   => count($courses),
            'total_students'  => $totalStudents,
            'avg_grade'       => $countAvg > 0 ? round($sumAvg / $countAvg, 2) : null,
            'pending_grades'  => $pendingGrades,
        ];
    }

    /**
     * Options de filtres disponibles
     */
    public function getFilterOptions(): array
    {
        $tid = tenant_id();
        return [
            'departments' => $this->fetchAll(
                "SELECT DISTINCT department FROM professors
                 WHERE tenant_id = ? AND department IS NOT NULL AND department != ''
                 ORDER BY department",
                [$tid]
            ),
        ];
    }

    // ─── Création / Mise à jour ────────────────────────────────────────────────

    public function createWithUser(array $userData, array $profData): int
    {
        return $this->transaction(function () use ($userData, $profData) {
            $userModel = new UserModel();

            $userId = $userModel->createUser(array_merge($userData, [
                'tenant_id' => tenant_id(),
                'role'      => 'professor',
                'status'    => 'active',
            ]));

            if (empty($profData['employee_id'])) {
                $count = $this->count();
                $profData['employee_id'] = 'PROF' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
            }

            $profData['user_id']   = $userId;
            $profData['tenant_id'] = tenant_id();
            $profData['hire_date'] = $profData['hire_date'] ?? date('Y-m-d');

            return $this->create($profData);
        });
    }

    public function updateWithUser(int $profId, array $userData, array $profData): bool
    {
        $prof = $this->findWithUser($profId);
        if (!$prof) return false;

        return $this->transaction(function () use ($prof, $profId, $userData, $profData) {
            $userModel = new UserModel();
            if ($userData) $userModel->update($prof['user_id'], $userData);
            if ($profData) $this->update($profId, $profData);
            return true;
        });
    }

    public function deleteWithUser(int $profId): bool
    {
        $prof = $this->findWithUser($profId);
        if (!$prof) return false;

        return $this->transaction(function () use ($prof, $profId) {
            // Désassigner les cours avant suppression
            $this->execute(
                "UPDATE courses SET professor_id = NULL WHERE professor_id = ? AND tenant_id = ?",
                [$profId, tenant_id()]
            );
            $this->delete($profId);
            $this->execute(
                "UPDATE users SET status = 'deleted' WHERE id = ?",
                [$prof['user_id']]
            );
            return true;
        });
    }

    public function employeeIdExists(string $employeeId, ?int $excludeId = null): bool
    {
        $sql    = "SELECT id FROM professors WHERE employee_id = ? AND tenant_id = ?";
        $params = [$employeeId, tenant_id()];
        if ($excludeId) { $sql .= " AND id != ?"; $params[] = $excludeId; }
        return (bool) $this->fetchOne($sql, $params);
    }
}
