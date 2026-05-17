<?php

namespace App\Models;

class StudentModel extends Model
{
    protected string $table       = 'students';
    protected bool   $tenantScoped = true;

    // ─── Lecture ──────────────────────────────────────────────────────────────

    public function findWithUser(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.phone,
                    u.avatar, u.status as user_status, u.last_login_at,
                    u.xp_points, u.level, u.streak_days, u.created_at as user_created_at
             FROM students s
             JOIN users u ON s.user_id = u.id
             WHERE s.id = ? AND s.tenant_id = ?",
            [$id, tenant_id()]
        );
    }

    public function findByUserId(int $userId): ?array
    {
        return $this->fetchOne(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.avatar
             FROM students s
             JOIN users u ON s.user_id = u.id
             WHERE s.user_id = ? AND s.tenant_id = ?",
            [$userId, tenant_id()]
        );
    }

    public function findByMatricule(string $matricule): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM students WHERE matricule = ? AND tenant_id = ?",
            [$matricule, tenant_id()]
        );
    }

    /**
     * Liste paginée avec recherche et filtres
     */
    public function list(
        string $search   = '',
        string $dept     = '',
        string $status   = '',
        string $level    = '',
        int    $page     = 1,
        int    $perPage  = 15
    ): array {
        $tenantId  = tenant_id();
        $offset    = ($page - 1) * $perPage;
        $where     = ["s.tenant_id = $tenantId", "u.status != 'deleted'"];
        $params    = [];

        if ($search) {
            $where[]  = "(u.first_name LIKE ? OR u.last_name LIKE ? OR s.matricule LIKE ? OR u.email LIKE ?)";
            $s        = "%$search%";
            $params   = array_merge($params, [$s, $s, $s, $s]);
        }
        if ($dept)   { $where[] = "s.department = ?";       $params[] = $dept; }
        if ($status) { $where[] = "s.status = ?";           $params[] = $status; }
        if ($level)  { $where[] = "s.level = ?";            $params[] = $level; }

        $whereStr = 'WHERE ' . implode(' AND ', $where);

        $total = (int) $this->scalar(
            "SELECT COUNT(*) FROM students s JOIN users u ON s.user_id = u.id $whereStr",
            $params
        );

        $data = $this->fetchAll(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.avatar,
                    u.status as user_status, u.last_login_at,
                    (SELECT AVG(average_score) FROM grades g WHERE g.student_id = s.id AND g.average_score IS NOT NULL) as avg_grade,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id) as course_count
             FROM students s
             JOIN users u ON s.user_id = u.id
             $whereStr
             ORDER BY u.last_name ASC, u.first_name ASC
             LIMIT ? OFFSET ?",
            array_merge($params, [$perPage, $offset])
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
     * Cours d'un étudiant avec ses notes
     */
    public function getCourses(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT c.id, c.code, c.title, c.credits, c.semester,
                    e.status as enrollment_status, e.enrolled_at,
                    g.average_score, g.letter_grade, g.mention,
                    CONCAT(u.first_name, ' ', u.last_name) as professor_name
             FROM enrollments e
             JOIN courses c ON e.course_id = c.id
             LEFT JOIN professors p ON c.professor_id = p.id
             LEFT JOIN users u ON p.user_id = u.id
             LEFT JOIN grades g ON g.enrollment_id = e.id
             WHERE e.student_id = ? AND e.tenant_id = ?
             ORDER BY c.semester, c.code",
            [$studentId, tenant_id()]
        );
    }

    /**
     * Statistiques détaillées d'un étudiant
     */
    public function getStats(int $studentId): array
    {
        $grades = $this->fetchAll(
            "SELECT average_score, letter_grade FROM grades
             WHERE student_id = ? AND average_score IS NOT NULL",
            [$studentId]
        );

        $scores  = array_column($grades, 'average_score');
        $avg     = $scores ? round(array_sum($scores) / count($scores), 2) : null;
        $max     = $scores ? max($scores) : null;
        $min     = $scores ? min($scores) : null;
        $passing = count(array_filter($scores, fn($s) => $s >= 10));

        $absences = (int) $this->scalar(
            "SELECT COUNT(*) FROM attendance WHERE student_id = ? AND status = 'absent'",
            [$studentId]
        );
        $totalSessions = (int) $this->scalar(
            "SELECT COUNT(*) FROM attendance WHERE student_id = ?",
            [$studentId]
        );

        $badges = (int) $this->scalar(
            "SELECT COUNT(*) FROM user_badges ub
             JOIN students s ON s.user_id = ub.user_id
             WHERE s.id = ?",
            [$studentId]
        );

        return [
            'avg_grade'      => $avg,
            'max_grade'      => $max,
            'min_grade'      => $min,
            'total_grades'   => count($grades),
            'passing_courses'=> $passing,
            'failing_courses'=> count($grades) - $passing,
            'absences'       => $absences,
            'attendance_rate'=> $totalSessions > 0
                                ? round((($totalSessions - $absences) / $totalSessions) * 100, 1)
                                : 100,
            'badges'         => $badges,
        ];
    }

    /**
     * Évolution des notes par semestre (pour graphique)
     */
    public function getProgressData(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT c.code, c.title, c.semester, g.average_score
             FROM grades g
             JOIN courses c ON g.course_id = c.id
             WHERE g.student_id = ? AND g.average_score IS NOT NULL
             ORDER BY c.semester, c.code",
            [$studentId]
        );
    }

    /**
     * Filtres disponibles dans le tenant
     */
    public function getFilterOptions(): array
    {
        $tid = tenant_id();
        return [
            'departments' => $this->fetchAll(
                "SELECT DISTINCT department FROM students
                 WHERE tenant_id = ? AND department IS NOT NULL AND department != ''
                 ORDER BY department",
                [$tid]
            ),
            'levels' => $this->fetchAll(
                "SELECT DISTINCT level FROM students
                 WHERE tenant_id = ? AND level IS NOT NULL AND level != ''
                 ORDER BY level",
                [$tid]
            ),
        ];
    }

    // ─── Création / Mise à jour ───────────────────────────────────────────────

    public function createWithUser(array $userData, array $studentData): int
    {
        return $this->transaction(function () use ($userData, $studentData) {
            $userModel = new UserModel();

            // Créer l'utilisateur
            $userId = $userModel->createUser(array_merge($userData, [
                'tenant_id' => tenant_id(),
                'role'      => 'student',
                'status'    => 'active',
            ]));

            // Générer le matricule si absent
            if (empty($studentData['matricule'])) {
                $count = $this->count();
                $studentData['matricule'] = 'MAT' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
            }

            // Créer le profil étudiant
            $studentData['user_id']   = $userId;
            $studentData['tenant_id'] = tenant_id();
            $studentData['enrollment_date'] = $studentData['enrollment_date'] ?? date('Y-m-d');

            $studentId = $this->create($studentData);

            // XP de bienvenue
            $userModel->addXP($userId, 50, 'welcome_bonus');

            return $studentId;
        });
    }

    public function updateWithUser(int $studentId, array $userData, array $studentData): bool
    {
        $student = $this->findWithUser($studentId);
        if (!$student) return false;

        return $this->transaction(function () use ($student, $studentId, $userData, $studentData) {
            $userModel = new UserModel();

            if ($userData) {
                $userModel->update($student['user_id'], $userData);
            }
            if ($studentData) {
                $this->update($studentId, $studentData);
            }
            return true;
        });
    }

    public function deleteWithUser(int $studentId): bool
    {
        $student = $this->findWithUser($studentId);
        if (!$student) return false;

        return $this->transaction(function () use ($student, $studentId) {
            $this->delete($studentId);
            $this->execute(
                "UPDATE users SET status = 'deleted' WHERE id = ?",
                [$student['user_id']]
            );
            return true;
        });
    }

    // ─── Import CSV ───────────────────────────────────────────────────────────

    public function importFromCSV(string $filePath): array
    {
        $results = ['success' => 0, 'errors' => []];
        $handle  = fopen($filePath, 'r');

        if (!$handle) {
            return ['success' => 0, 'errors' => ['Impossible de lire le fichier']];
        }

        // Ignorer l'en-tête
        fgetcsv($handle);
        $line = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if (count($row) < 4) {
                $results['errors'][] = "Ligne $line : format invalide (min 4 colonnes)";
                continue;
            }

            [$firstName, $lastName, $email, $department] = $row;
            $level    = $row[4] ?? 'M1';
            $password = $row[5] ?? 'SmartCampus2025!';

            if (empty($firstName) || empty($lastName) || empty($email)) {
                $results['errors'][] = "Ligne $line : données manquantes";
                continue;
            }

            $userModel = new UserModel();
            if ($userModel->emailExists($email, tenant_id())) {
                $results['errors'][] = "Ligne $line : email $email déjà utilisé";
                continue;
            }

            try {
                $this->createWithUser(
                    ['first_name' => trim($firstName), 'last_name' => trim($lastName),
                     'email' => trim($email), 'password' => $password],
                    ['department' => trim($department), 'level' => trim($level)]
                );
                $results['success']++;
            } catch (\Throwable $e) {
                $results['errors'][] = "Ligne $line : " . $e->getMessage();
            }
        }

        fclose($handle);
        return $results;
    }

    // ─── Matricule unique ─────────────────────────────────────────────────────

    public function matriculeExists(string $matricule, ?int $excludeId = null): bool
    {
        $sql    = "SELECT id FROM students WHERE matricule = ? AND tenant_id = ?";
        $params = [$matricule, tenant_id()];

        if ($excludeId) {
            $sql    .= " AND id != ?";
            $params[] = $excludeId;
        }

        return (bool) $this->fetchOne($sql, $params);
    }

    /**
     * Étudiants en difficulté (moyenne < 10)
     */
    public function getAtRisk(): array
    {
        return $this->fetchAll(
            "SELECT s.id, u.first_name, u.last_name, u.email, u.avatar,
                    AVG(g.average_score) as avg,
                    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as absences
             FROM students s
             JOIN users u ON s.user_id = u.id
             LEFT JOIN grades g ON g.student_id = s.id
             LEFT JOIN attendance a ON a.student_id = s.id
             WHERE s.tenant_id = ? AND s.status = 'active'
             GROUP BY s.id
             HAVING avg < 10 OR absences > 5
             ORDER BY avg ASC
             LIMIT 10",
            [tenant_id()]
        );
    }

    /**
     * Top étudiants (pour leaderboard)
     */
    public function getTopStudents(int $limit = 10): array
    {
        return $this->fetchAll(
            "SELECT s.id, u.first_name, u.last_name, u.avatar,
                    u.xp_points, u.level, u.streak_days,
                    AVG(g.average_score) as avg_grade,
                    COUNT(ub.badge_id) as badge_count
             FROM students s
             JOIN users u ON s.user_id = u.id
             LEFT JOIN grades g ON g.student_id = s.id AND g.average_score IS NOT NULL
             LEFT JOIN user_badges ub ON ub.user_id = u.id
             WHERE s.tenant_id = ? AND s.status = 'active'
             GROUP BY s.id
             ORDER BY u.xp_points DESC
             LIMIT ?",
            [tenant_id(), $limit]
        );
    }
}
