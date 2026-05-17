<?php

namespace App\Models;

class GradeModel extends Model
{
    protected string $table       = 'grades';
    protected bool   $tenantScoped = true;

    // ─── Lecture ──────────────────────────────────────────────────────────────

    public function findByEnrollment(int $enrollmentId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM grades WHERE enrollment_id = ? AND tenant_id = ?",
            [$enrollmentId, tenant_id()]
        );
    }

    public function findByCourseAndStudent(int $courseId, int $studentId): ?array
    {
        return $this->fetchOne(
            "SELECT * FROM grades WHERE course_id = ? AND student_id = ? AND tenant_id = ?",
            [$courseId, $studentId, tenant_id()]
        );
    }

    /**
     * Notes d'un cours avec infos étudiants
     */
    public function getByCourse(int $courseId): array
    {
        return $this->fetchAll(
            "SELECT
                s.id as student_id, s.matricule, s.level,
                u.first_name, u.last_name, u.email, u.avatar,
                e.id as enrollment_id, e.status as enrollment_status,
                g.id as grade_id,
                g.assignment_score, g.midterm_score, g.final_score, g.bonus_score,
                g.assignment_weight, g.midterm_weight, g.final_weight,
                g.average_score, g.letter_grade, g.mention,
                g.is_validated, g.rattrapage_score, g.comments,
                g.graded_at
             FROM enrollments e
             JOIN students s ON e.student_id = s.id
             JOIN users u ON s.user_id = u.id
             LEFT JOIN grades g ON g.enrollment_id = e.id AND g.tenant_id = ?
             WHERE e.course_id = ? AND e.tenant_id = ?
             ORDER BY u.last_name, u.first_name",
            [tenant_id(), $courseId, tenant_id()]
        );
    }

    /**
     * Notes d'un étudiant (toutes matières)
     */
    public function getByStudent(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT
                g.*,
                c.code, c.title, c.credits, c.coefficient, c.semester, c.department,
                CONCAT(pu.first_name, ' ', pu.last_name) as professor_name
             FROM grades g
             JOIN courses c ON g.course_id = c.id
             LEFT JOIN professors p ON c.professor_id = p.id
             LEFT JOIN users pu ON p.user_id = pu.id
             WHERE g.student_id = ? AND g.tenant_id = ?
             ORDER BY c.semester ASC, c.code ASC",
            [$studentId, tenant_id()]
        );
    }

    /**
     * Notes par semestre pour un étudiant
     */
    public function getByStudentGrouped(int $studentId): array
    {
        $grades = $this->getByStudent($studentId);
        $grouped = [];

        foreach ($grades as $g) {
            $sem = 'Semestre ' . ($g['semester'] ?? '?');
            if (!isset($grouped[$sem])) {
                $grouped[$sem] = ['grades' => [], 'avg' => 0, 'credits_total' => 0, 'credits_validated' => 0];
            }
            $grouped[$sem]['grades'][] = $g;
        }

        // Calculer moyennes par semestre (pondérées par coefficient)
        foreach ($grouped as $sem => &$data) {
            $totalCoef   = 0;
            $totalPoints = 0;
            $creditsTotal = 0;
            $creditsValidated = 0;

            foreach ($data['grades'] as $g) {
                if ($g['average_score'] !== null) {
                    $coef          = (float) ($g['coefficient'] ?? 1);
                    $totalPoints  += (float) $g['average_score'] * $coef;
                    $totalCoef    += $coef;
                }
                $creditsTotal += (float) ($g['credits'] ?? 0);
                if ($g['average_score'] !== null && $g['average_score'] >= 10) {
                    $creditsValidated += (float) ($g['credits'] ?? 0);
                }
            }

            $data['avg']                = $totalCoef > 0 ? round($totalPoints / $totalCoef, 2) : null;
            $data['credits_total']      = $creditsTotal;
            $data['credits_validated']  = $creditsValidated;
        }

        return $grouped;
    }

    // ─── Sauvegarde ───────────────────────────────────────────────────────────

    /**
     * Sauvegarder ou mettre à jour une note
     */
    public function saveGrade(array $data): int|bool
    {
        $tenantId = tenant_id();

        // Calculer la moyenne pondérée
        $avg = $this->computeAverage(
            $data['assignment_score'] ?? null,
            $data['midterm_score']    ?? null,
            $data['final_score']      ?? null,
            $data['bonus_score']      ?? null,
            $data['assignment_weight'] ?? 20,
            $data['midterm_weight']    ?? 30,
            $data['final_weight']      ?? 50
        );

        $data['average_score'] = $avg;
        $data['letter_grade']  = $avg !== null ? $this->letterGrade($avg) : null;
        $data['mention']       = $avg !== null ? $this->mention($avg) : null;
        $data['graded_at']     = date('Y-m-d H:i:s');
        $data['tenant_id']     = $tenantId;

        // Vérifier si une note existe déjà
        $existing = $this->findByCourseAndStudent(
            (int) $data['course_id'],
            (int) $data['student_id']
        );

        if ($existing) {
            unset($data['tenant_id']); // déjà dans la clause WHERE via update()
            $this->update($existing['id'], $data);
            return $existing['id'];
        }

        return $this->create($data);
    }

    /**
     * Saisie en masse (toute la classe en une fois)
     */
    public function bulkSave(int $courseId, array $gradesData): array
    {
        $results = ['saved' => 0, 'errors' => []];

        foreach ($gradesData as $studentId => $scores) {
            try {
                $enrollment = $this->fetchOne(
                    "SELECT id FROM enrollments WHERE course_id = ? AND student_id = ? AND tenant_id = ?",
                    [$courseId, $studentId, tenant_id()]
                );

                $this->saveGrade([
                    'course_id'         => $courseId,
                    'student_id'        => (int) $studentId,
                    'enrollment_id'     => $enrollment['id'] ?? null,
                    'professor_id'      => (int) ($scores['professor_id'] ?? 0) ?: null,
                    'assignment_score'  => isset($scores['assignment']) && $scores['assignment'] !== '' ? (float) $scores['assignment'] : null,
                    'midterm_score'     => isset($scores['midterm'])    && $scores['midterm']    !== '' ? (float) $scores['midterm']    : null,
                    'final_score'       => isset($scores['final'])      && $scores['final']      !== '' ? (float) $scores['final']      : null,
                    'bonus_score'       => isset($scores['bonus'])      && $scores['bonus']      !== '' ? (float) $scores['bonus']      : null,
                    'assignment_weight' => (int) ($scores['assignment_weight'] ?? 20),
                    'midterm_weight'    => (int) ($scores['midterm_weight']    ?? 30),
                    'final_weight'      => (int) ($scores['final_weight']      ?? 50),
                    'comments'          => $scores['comments'] ?? null,
                ]);

                // Mettre à jour le GPA de l'étudiant
                $this->updateStudentGPA((int) $studentId);
                $results['saved']++;

            } catch (\Throwable $e) {
                $results['errors'][] = "Étudiant $studentId : " . $e->getMessage();
            }
        }

        return $results;
    }

    /**
     * Valider les notes d'un cours (les figer)
     */
    public function validateCourse(int $courseId): int
    {
        $stmt = $this->execute(
            "UPDATE grades SET is_validated = 1, updated_at = NOW()
             WHERE course_id = ? AND tenant_id = ? AND average_score IS NOT NULL",
            [$courseId, tenant_id()]
        );
        return $stmt->rowCount();
    }

    // ─── Statistiques ─────────────────────────────────────────────────────────

    /**
     * Statistiques globales du tenant
     */
    public function getGlobalStats(): array
    {
        $row = $this->fetchOne(
            "SELECT
                AVG(average_score) as avg,
                MAX(average_score) as max,
                MIN(average_score) as min_score,
                COUNT(*) as total,
                SUM(CASE WHEN average_score >= 10 THEN 1 ELSE 0 END) as passing,
                SUM(CASE WHEN average_score >= 16 THEN 1 ELSE 0 END) as tres_bien,
                SUM(CASE WHEN average_score >= 14 AND average_score < 16 THEN 1 ELSE 0 END) as bien,
                SUM(CASE WHEN average_score >= 12 AND average_score < 14 THEN 1 ELSE 0 END) as assez_bien,
                SUM(CASE WHEN average_score >= 10 AND average_score < 12 THEN 1 ELSE 0 END) as passable,
                SUM(CASE WHEN average_score < 10 THEN 1 ELSE 0 END) as insuff
             FROM grades
             WHERE tenant_id = ? AND average_score IS NOT NULL",
            [tenant_id()]
        );

        return $row ?? [];
    }

    /**
     * Moyenne par cours (pour graphique dashboard)
     */
    public function getAverageByCourse(int $limit = 10): array
    {
        return $this->fetchAll(
            "SELECT c.code, c.title, c.semester,
                    AVG(g.average_score) as avg_score,
                    COUNT(g.id) as graded_count
             FROM grades g
             JOIN courses c ON g.course_id = c.id
             WHERE g.tenant_id = ? AND g.average_score IS NOT NULL
             GROUP BY g.course_id
             ORDER BY avg_score DESC
             LIMIT ?",
            [tenant_id(), $limit]
        );
    }

    /**
     * Historique des notes d'un étudiant (pour graphique progression)
     */
    public function getProgressionData(int $studentId): array
    {
        return $this->fetchAll(
            "SELECT c.code, c.title, c.semester, c.credits, c.coefficient,
                    g.average_score, g.letter_grade, g.mention
             FROM grades g
             JOIN courses c ON g.course_id = c.id
             WHERE g.student_id = ? AND g.tenant_id = ? AND g.average_score IS NOT NULL
             ORDER BY c.semester, c.code",
            [$studentId, tenant_id()]
        );
    }

    // ─── GPA & Calculs ────────────────────────────────────────────────────────

    /**
     * Calcul de la moyenne pondérée
     */
    public function computeAverage(
        ?float $assignment, ?float $midterm, ?float $final, ?float $bonus,
        int $wA = 20, int $wM = 30, int $wF = 50
    ): ?float {
        $total  = 0;
        $weight = 0;

        if ($assignment !== null) { $total += $assignment * $wA; $weight += $wA; }
        if ($midterm    !== null) { $total += $midterm    * $wM; $weight += $wM; }
        if ($final      !== null) { $total += $final      * $wF; $weight += $wF; }

        if ($weight === 0) return null;

        $avg = $total / $weight;

        // Ajouter le bonus (plafonné à 20)
        if ($bonus !== null) {
            $avg = min(20, $avg + $bonus);
        }

        return round($avg, 2);
    }

    /**
     * Mettre à jour le GPA d'un étudiant
     */
    public function updateStudentGPA(int $studentId): void
    {
        $row = $this->fetchOne(
            "SELECT
                SUM(g.average_score * c.coefficient) / NULLIF(SUM(c.coefficient), 0) as gpa
             FROM grades g
             JOIN courses c ON g.course_id = c.id
             WHERE g.student_id = ? AND g.tenant_id = ? AND g.average_score IS NOT NULL",
            [$studentId, tenant_id()]
        );

        $gpa = $row['gpa'] ? round((float) $row['gpa'], 2) : 0;

        $this->execute(
            "UPDATE students SET gpa = ? WHERE id = ? AND tenant_id = ?",
            [$gpa, $studentId, tenant_id()]
        );
    }

    // ─── Conversion notes ─────────────────────────────────────────────────────

    public function letterGrade(float $score): string
    {
        return match(true) {
            $score >= 18 => 'A+',
            $score >= 16 => 'A',
            $score >= 14 => 'B+',
            $score >= 12 => 'B',
            $score >= 10 => 'C',
            $score >= 8  => 'D',
            default      => 'F',
        };
    }

    public function mention(float $score): string
    {
        return match(true) {
            $score >= 16 => 'Très Bien',
            $score >= 14 => 'Bien',
            $score >= 12 => 'Assez Bien',
            $score >= 10 => 'Passable',
            default      => 'Insuffisant',
        };
    }

    /**
     * Données bulletin complet pour un étudiant
     */
    public function getBulletinData(int $studentId): array
    {
        $student = $this->fetchOne(
            "SELECT s.*, u.first_name, u.last_name, u.email, u.avatar
             FROM students s JOIN users u ON s.user_id = u.id
             WHERE s.id = ? AND s.tenant_id = ?",
            [$studentId, tenant_id()]
        );

        if (!$student) return [];

        $grouped = $this->getByStudentGrouped($studentId);

        // Moyenne générale pondérée (tous semestres)
        $totalPoints = 0;
        $totalCoef   = 0;
        $totalCredits = 0;
        $validatedCredits = 0;

        foreach ($grouped as $semData) {
            foreach ($semData['grades'] as $g) {
                if ($g['average_score'] !== null) {
                    $coef = (float) ($g['coefficient'] ?? 1);
                    $totalPoints += (float) $g['average_score'] * $coef;
                    $totalCoef   += $coef;
                }
                $totalCredits += (float) ($g['credits'] ?? 0);
                if ($g['average_score'] >= 10) {
                    $validatedCredits += (float) ($g['credits'] ?? 0);
                }
            }
        }

        $generalAvg = $totalCoef > 0 ? round($totalPoints / $totalCoef, 2) : null;

        // Rang dans la promotion
        $rank = $this->getRank($studentId, $generalAvg);

        return [
            'student'           => $student,
            'semesters'         => $grouped,
            'general_avg'       => $generalAvg,
            'mention'           => $generalAvg ? $this->mention($generalAvg) : null,
            'total_credits'     => $totalCredits,
            'validated_credits' => $validatedCredits,
            'rank'              => $rank,
            'generated_at'      => date('d/m/Y H:i'),
        ];
    }

    /**
     * Classement d'un étudiant dans sa promotion
     */
    private function getRank(int $studentId, ?float $avg): array
    {
        if ($avg === null) return ['position' => null, 'total' => null];

        $rows = $this->fetchAll(
            "SELECT g.student_id, AVG(g.average_score) as avg
             FROM grades g
             JOIN students s ON g.student_id = s.id
             WHERE g.tenant_id = ? AND g.average_score IS NOT NULL
             GROUP BY g.student_id
             ORDER BY avg DESC",
            [tenant_id()]
        );

        $total = count($rows);
        $position = 1;
        foreach ($rows as $row) {
            if ($row['student_id'] == $studentId) break;
            $position++;
        }

        return compact('position', 'total');
    }
}
