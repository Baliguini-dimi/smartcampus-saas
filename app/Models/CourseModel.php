<?php

namespace App\Models;

class CourseModel extends Model
{
    protected string $table       = 'courses';
    protected bool   $tenantScoped = true;

    // ─── Lecture ──────────────────────────────────────────────────────────────

    public function findWithProfessor(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT c.*,
                    p.id as prof_id,
                    p.employee_id, p.department as prof_dept,
                    p.specialization,
                    u.first_name as prof_first, u.last_name as prof_last,
                    u.email as prof_email, u.avatar as prof_avatar,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as enrolled_count,
                    (SELECT COUNT(*) FROM quizzes q WHERE q.course_id = c.id) as quiz_count,
                    (SELECT AVG(g.average_score) FROM grades g WHERE g.course_id = c.id AND g.average_score IS NOT NULL) as avg_grade
             FROM courses c
             LEFT JOIN professors p ON c.professor_id = p.id
             LEFT JOIN users u ON p.user_id = u.id
             WHERE c.id = ? AND c.tenant_id = ?",
            [$id, tenant_id()]
        );
    }

    /**
     * Liste paginée avec recherche et filtres
     */
    public function list(
        string $search   = '',
        string $dept     = '',
        string $semester = '',
        string $level    = '',
        string $status   = 'active',
        int    $page     = 1,
        int    $perPage  = 15
    ): array {
        $tenantId = tenant_id();
        $where    = ["c.tenant_id = $tenantId"];
        $params   = [];

        if ($search) {
            $where[]  = "(c.code LIKE ? OR c.title LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
            $s        = "%$search%";
            $params   = array_merge($params, [$s, $s, $s, $s]);
        }
        if ($dept)     { $where[] = "c.department = ?";  $params[] = $dept; }
        if ($semester) { $where[] = "c.semester = ?";    $params[] = $semester; }
        if ($level)    { $where[] = "c.level = ?";       $params[] = $level; }
        if ($status)   { $where[] = "c.status = ?";      $params[] = $status; }

        $whereStr = 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->scalar(
            "SELECT COUNT(*) FROM courses c
             LEFT JOIN professors p ON c.professor_id = p.id
             LEFT JOIN users u ON p.user_id = u.id
             $whereStr",
            $params
        );

        $data = $this->fetchAll(
            "SELECT c.*,
                    CONCAT(u.first_name, ' ', u.last_name) as professor_name,
                    u.avatar as prof_avatar,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as enrolled_count,
                    (SELECT AVG(g.average_score) FROM grades g WHERE g.course_id = c.id AND g.average_score IS NOT NULL) as avg_grade
             FROM courses c
             LEFT JOIN professors p ON c.professor_id = p.id
             LEFT JOIN users u ON p.user_id = u.id
             $whereStr
             ORDER BY c.semester ASC, c.code ASC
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
     * Cours d'un professeur
     */
    public function getByProfessor(int $professorId): array
    {
        return $this->fetchAll(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as enrolled_count,
                    (SELECT AVG(g.average_score) FROM grades g WHERE g.course_id = c.id) as avg_grade
             FROM courses c
             WHERE c.professor_id = ? AND c.tenant_id = ? AND c.status = 'active'
             ORDER BY c.semester, c.code",
            [$professorId, tenant_id()]
        );
    }

    /**
     * Étudiants inscrits à un cours
     */
    public function getEnrolledStudents(int $courseId): array
    {
        return $this->fetchAll(
            "SELECT s.id, s.matricule, s.level, s.department,
                    u.first_name, u.last_name, u.email, u.avatar,
                    e.enrolled_at, e.status as enrollment_status,
                    g.average_score, g.letter_grade, g.mention
             FROM enrollments e
             JOIN students s ON e.student_id = s.id
             JOIN users u ON s.user_id = u.id
             LEFT JOIN grades g ON g.enrollment_id = e.id
             WHERE e.course_id = ? AND e.tenant_id = ?
             ORDER BY u.last_name, u.first_name",
            [$courseId, tenant_id()]
        );
    }

    /**
     * Quiz d'un cours
     */
    public function getQuizzes(int $courseId): array
    {
        return $this->fetchAll(
            "SELECT q.*,
                    CONCAT(u.first_name, ' ', u.last_name) as creator_name,
                    (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) as question_count,
                    (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id) as attempt_count
             FROM quizzes q
             JOIN users u ON q.created_by = u.id
             WHERE q.course_id = ? AND q.tenant_id = ?
             ORDER BY q.created_at DESC",
            [$courseId, tenant_id()]
        );
    }

    /**
     * Statistiques d'un cours
     */
    public function getStats(int $courseId): array
    {
        $grades = $this->fetchAll(
            "SELECT g.average_score FROM grades g
             WHERE g.course_id = ? AND g.average_score IS NOT NULL",
            [$courseId]
        );

        $scores  = array_column($grades, 'average_score');
        $avg     = $scores ? round(array_sum($scores) / count($scores), 2) : null;
        $passing = count(array_filter($scores, fn($s) => $s >= 10));
        $total   = count($scores);

        $dist = [
            'tres_bien'  => count(array_filter($scores, fn($s) => $s >= 16)),
            'bien'       => count(array_filter($scores, fn($s) => $s >= 14 && $s < 16)),
            'assez_bien' => count(array_filter($scores, fn($s) => $s >= 12 && $s < 14)),
            'passable'   => count(array_filter($scores, fn($s) => $s >= 10 && $s < 12)),
            'insuff'     => count(array_filter($scores, fn($s) => $s < 10)),
        ];

        $enrolled = (int) $this->scalar(
            "SELECT COUNT(*) FROM enrollments WHERE course_id = ? AND tenant_id = ?",
            [$courseId, tenant_id()]
        );

        return [
            'enrolled'       => $enrolled,
            'graded'         => $total,
            'avg_grade'      => $avg,
            'passing'        => $passing,
            'failing'        => $total - $passing,
            'pass_rate'      => $total > 0 ? round($passing / $total * 100, 1) : 0,
            'distribution'   => $dist,
            'max'            => $scores ? max($scores) : null,
            'min'            => $scores ? min($scores) : null,
        ];
    }

    /**
     * Options pour les selects (filtres)
     */
    public function getFilterOptions(): array
    {
        $tid = tenant_id();
        return [
            'departments' => $this->fetchAll(
                "SELECT DISTINCT department FROM courses
                 WHERE tenant_id = ? AND department IS NOT NULL AND department != ''
                 ORDER BY department", [$tid]
            ),
            'semesters' => $this->fetchAll(
                "SELECT DISTINCT semester FROM courses
                 WHERE tenant_id = ? ORDER BY semester", [$tid]
            ),
            'levels' => $this->fetchAll(
                "SELECT DISTINCT level FROM courses
                 WHERE tenant_id = ? AND level IS NOT NULL AND level != ''
                 ORDER BY level", [$tid]
            ),
        ];
    }

    /**
     * Liste des professeurs pour le select
     */
    public function getProfessorsForSelect(): array
    {
        return $this->fetchAll(
            "SELECT p.id, u.first_name, u.last_name, p.specialization
             FROM professors p
             JOIN users u ON p.user_id = u.id
             WHERE p.tenant_id = ? AND p.status = 'active'
             ORDER BY u.last_name, u.first_name",
            [tenant_id()]
        );
    }

    // ─── Inscriptions ─────────────────────────────────────────────────────────

    public function enroll(int $courseId, int $studentId): bool
    {
        $exists = $this->fetchOne(
            "SELECT id FROM enrollments WHERE course_id = ? AND student_id = ? AND tenant_id = ?",
            [$courseId, $studentId, tenant_id()]
        );
        if ($exists) return false;

        $db = Database::getInstance();
        $db->prepare(
            "INSERT INTO enrollments (tenant_id, course_id, student_id, enrolled_at)
             VALUES (?, ?, ?, NOW())"
        )->execute([tenant_id(), $courseId, $studentId]);

        return true;
    }

    public function unenroll(int $courseId, int $studentId): bool
    {
        $this->execute(
            "DELETE FROM enrollments WHERE course_id = ? AND student_id = ? AND tenant_id = ?",
            [$courseId, $studentId, tenant_id()]
        );
        return true;
    }

    public function isEnrolled(int $courseId, int $studentId): bool
    {
        return (bool) $this->fetchOne(
            "SELECT id FROM enrollments WHERE course_id = ? AND student_id = ? AND tenant_id = ?",
            [$courseId, $studentId, tenant_id()]
        );
    }

    // ─── Code unique ──────────────────────────────────────────────────────────

    public function codeExists(string $code, ?int $year = null, ?int $excludeId = null): bool
    {
        $sql    = "SELECT id FROM courses WHERE code = ? AND tenant_id = ?";
        $params = [$code, tenant_id()];

        if ($year) {
            $sql    .= " AND academic_year = ?";
            $params[] = $year . '-' . ($year + 1);
        }
        if ($excludeId) {
            $sql    .= " AND id != ?";
            $params[] = $excludeId;
        }

        return (bool) $this->fetchOne($sql, $params);
    }

    /**
     * Mise à jour contenu IA (description, objectifs, syllabus)
     */
    public function updateContent(int $id, string $description, string $objectives, string $syllabus): bool
    {
        return $this->update($id, compact('description', 'objectives', 'syllabus'));
    }

    /**
     * Cours disponibles pour inscription (pas encore inscrits)
     */
    public function getAvailableForStudent(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT c.*, CONCAT(u.first_name, ' ', u.last_name) as professor_name
             FROM courses c
             LEFT JOIN professors p ON c.professor_id = p.id
             LEFT JOIN users u ON p.user_id = u.id
             WHERE c.tenant_id = ? AND c.status = 'active'
               AND c.id NOT IN (
                 SELECT course_id FROM enrollments WHERE student_id = ? AND tenant_id = ?
               )
             ORDER BY c.semester, c.code",
            [tenant_id(), $studentId, tenant_id()]
        );
    }
}
