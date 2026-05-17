<?php

namespace App\Controllers;

use App\Models\CourseModel;
use App\Models\StudentModel;

class CourseController extends Controller
{
    private CourseModel $courses;

    public function __construct()
    {
        $this->courses = new CourseModel();
    }

    // ─── Liste ────────────────────────────────────────────────────────────────

    public function index(): void
    {
        $search   = trim($this->input('search', ''));
        $dept     = $this->input('dept', '');
        $semester = $this->input('semester', '');
        $level    = $this->input('level', '');
        $status   = $this->input('status', 'active');
        $page     = max(1, (int) $this->input('page', 1));

        // Pour un prof : uniquement ses cours
        if (has_role('professor')) {
            $db     = \App\Models\Database::getInstance();
            $prof   = $db->prepare("SELECT id FROM professors WHERE user_id = ? AND tenant_id = ?");
            $prof->execute([auth_id(), tenant_id()]);
            $profData = $prof->fetch(\PDO::FETCH_ASSOC);
            $profId   = $profData['id'] ?? 0;

            $allCourses = $this->courses->getByProfessor($profId);
            $this->view('courses/index', [
                'pageTitle' => 'Mes cours',
                'courses'   => $allCourses,
                'pagination'=> ['total' => count($allCourses), 'total_pages' => 1],
                'filters'   => $this->courses->getFilterOptions(),
                'search' => '', 'dept' => '', 'semester' => '', 'level' => '', 'status' => 'active',
                'isProfView' => true,
            ]);
            return;
        }

        $result  = $this->courses->list($search, $dept, $semester, $level, $status, $page);
        $filters = $this->courses->getFilterOptions();

        $this->view('courses/index', [
            'pageTitle'  => 'Cours',
            'courses'    => $result['data'],
            'pagination' => $result,
            'filters'    => $filters,
            'search'     => $search,
            'dept'       => $dept,
            'semester'   => $semester,
            'level'      => $level,
            'status'     => $status,
            'isProfView' => false,
        ]);
    }

    // ─── Détail ───────────────────────────────────────────────────────────────

    public function show(string $id): void
    {
        $course = $this->courses->findWithProfessor((int) $id);

        if (!$course) {
            flash('error', 'Cours introuvable.');
            $this->redirect(url('courses'));
            return;
        }

        $students = $this->courses->getEnrolledStudents((int) $id);
        $quizzes  = $this->courses->getQuizzes((int) $id);
        $stats    = $this->courses->getStats((int) $id);

        // Pour un étudiant : vérifier s'il est inscrit
        $isEnrolled = false;
        $studentId  = 0;
        if (has_role('student')) {
            $stuModel  = new StudentModel();
            $stuData   = $stuModel->findByUserId(auth_id());
            $studentId = $stuData['id'] ?? 0;
            $isEnrolled = $studentId
                ? $this->courses->isEnrolled((int) $id, $studentId)
                : false;
        }

        $this->view('courses/show', [
            'pageTitle'  => $course['code'] . ' — ' . $course['title'],
            'course'     => $course,
            'students'   => $students,
            'quizzes'    => $quizzes,
            'stats'      => $stats,
            'isEnrolled' => $isEnrolled,
            'studentId'  => $studentId,
        ]);
    }

    // ─── Formulaire création ──────────────────────────────────────────────────

    public function create(): void
    {
        $this->view('courses/create', [
            'pageTitle'  => 'Nouveau cours',
            'professors' => $this->courses->getProfessorsForSelect(),
            'levels'     => ['L1','L2','L3','M1','M2','D1','D2','D3'],
            'types'      => ['CM' => 'Cours Magistral','TD' => 'Travaux Dirigés','TP' => 'Travaux Pratiques','Mixte' => 'Mixte'],
        ]);
    }

    // ─── Enregistrement ───────────────────────────────────────────────────────

    public function store(): void
    {
        $this->validateCsrf();

        $data = [
            'code'          => strtoupper(trim($this->input('code', ''))),
            'title'         => trim($this->input('title', '')),
            'description'   => trim($this->input('description', '')),
            'department'    => trim($this->input('department', '')),
            'level'         => $this->input('level', 'M1'),
            'credits'       => (float) $this->input('credits', 3),
            'coefficient'   => (float) $this->input('coefficient', 1),
            'capacity'      => (int) $this->input('capacity', 50),
            'semester'      => (int) $this->input('semester', 1),
            'academic_year' => $this->input('academic_year', date('Y') . '-' . (date('Y') + 1)),
            'professor_id'  => (int) $this->input('professor_id') ?: null,
            'type'          => $this->input('type', 'CM'),
            'status'        => 'active',
        ];

        $errors = $this->validate($data, [
            'code'  => 'required|max:50',
            'title' => 'required|max:255',
        ]);

        if ($errors) {
            flash('error', array_values($errors)[0]);
            $this->redirect(url('admin/courses/create'));
            return;
        }

        if ($this->courses->codeExists($data['code'])) {
            flash('error', "Le code {$data['code']} est déjà utilisé cette année académique.");
            $this->redirect(url('admin/courses/create'));
            return;
        }

        $id = $this->courses->create($data);
        $this->log('course.created', $id);

        flash('success', "Cours « {$data['title']} » créé avec succès.");
        $this->redirect(url("courses/$id"));
    }

    // ─── Formulaire édition ───────────────────────────────────────────────────

    public function edit(string $id): void
    {
        $course = $this->courses->findWithProfessor((int) $id);

        if (!$course) {
            flash('error', 'Cours introuvable.');
            $this->redirect(url('courses'));
            return;
        }

        $this->view('courses/edit', [
            'pageTitle'  => 'Modifier ' . $course['code'],
            'course'     => $course,
            'professors' => $this->courses->getProfessorsForSelect(),
            'levels'     => ['L1','L2','L3','M1','M2','D1','D2','D3'],
            'types'      => ['CM' => 'Cours Magistral','TD' => 'Travaux Dirigés','TP' => 'Travaux Pratiques','Mixte' => 'Mixte'],
        ]);
    }

    // ─── Mise à jour ──────────────────────────────────────────────────────────

    public function update(string $id): void
    {
        $this->validateCsrf();

        $courseId = (int) $id;
        $course   = $this->courses->findWithProfessor($courseId);

        if (!$course) {
            flash('error', 'Cours introuvable.');
            $this->redirect(url('courses'));
            return;
        }

        $data = array_filter([
            'title'        => trim($this->input('title', '')),
            'description'  => trim($this->input('description', '')),
            'objectives'   => trim($this->input('objectives', '')),
            'syllabus'     => trim($this->input('syllabus', '')),
            'department'   => trim($this->input('department', '')),
            'level'        => $this->input('level', ''),
            'credits'      => $this->input('credits') ? (float) $this->input('credits') : null,
            'coefficient'  => $this->input('coefficient') ? (float) $this->input('coefficient') : null,
            'capacity'     => $this->input('capacity') ? (int) $this->input('capacity') : null,
            'semester'     => $this->input('semester') ? (int) $this->input('semester') : null,
            'professor_id' => $this->input('professor_id') ? (int) $this->input('professor_id') : null,
            'type'         => $this->input('type', ''),
            'status'       => $this->input('status', ''),
        ], fn($v) => $v !== null && $v !== '');

        $this->courses->update($courseId, $data);
        $this->log('course.updated', $courseId);

        flash('success', 'Cours mis à jour avec succès.');
        $this->redirect(url("courses/$courseId"));
    }

    // ─── Suppression ──────────────────────────────────────────────────────────

    public function destroy(string $id): void
    {
        $this->validateCsrf();

        $courseId = (int) $id;
        $course   = $this->courses->findWithProfessor($courseId);

        if (!$course) {
            flash('error', 'Cours introuvable.');
            $this->redirect(url('courses'));
            return;
        }

        // Archiver plutôt que supprimer
        $this->courses->update($courseId, ['status' => 'archived']);
        $this->log('course.archived', $courseId);

        flash('success', "Cours « {$course['title']} » archivé.");
        $this->redirect(url('courses'));
    }

    // ─── Inscription étudiant ─────────────────────────────────────────────────

    public function enroll(string $id): void
    {
        $this->validateCsrf();

        $courseId  = (int) $id;
        $studentId = (int) $this->input('student_id');

        if (!$studentId && has_role('student')) {
            $stuModel  = new StudentModel();
            $stuData   = $stuModel->findByUserId(auth_id());
            $studentId = $stuData['id'] ?? 0;
        }

        if (!$studentId) {
            flash('error', 'Étudiant non trouvé.');
            $this->redirect(url("courses/$courseId"));
            return;
        }

        $course = $this->courses->findWithProfessor($courseId);
        if (!$course) {
            flash('error', 'Cours introuvable.');
            $this->redirect(url('courses'));
            return;
        }

        if ($course['enrolled_count'] >= $course['capacity']) {
            flash('error', 'Ce cours a atteint sa capacité maximale.');
            $this->redirect(url("courses/$courseId"));
            return;
        }

        $ok = $this->courses->enroll($courseId, $studentId);
        flash($ok ? 'success' : 'error', $ok
            ? 'Inscription au cours effectuée.'
            : 'Vous êtes déjà inscrit à ce cours.'
        );

        $this->redirect(url("courses/$courseId"));
    }

    // ─── Génération contenu IA ────────────────────────────────────────────────

    public function generateContent(string $id): void
    {
        $courseId = (int) $id;
        $course   = $this->courses->findWithProfessor($courseId);

        if (!$course) {
            $this->error('Cours introuvable', 404);
            return;
        }

        // Vérifier quota IA
        $tenantModel = new \App\Models\TenantModel();
        if (!$tenantModel->canUseAI(tenant_id())) {
            $this->error('Quota IA atteint pour ce mois. Passez au plan supérieur.', 429);
            return;
        }

        try {
            $aiService = new \App\Services\AI\GroqService();
            $content   = $aiService->generateCourseContent($course['title'], $course['code']);

            $this->courses->updateContent(
                $courseId,
                $content['description'] ?? '',
                is_array($content['objectives']) ? implode("\n", $content['objectives']) : ($content['objectives'] ?? ''),
                is_array($content['syllabus'])   ? implode("\n", $content['syllabus'])   : ($content['syllabus']   ?? '')
            );

            $tenantModel->incrementAiCalls(tenant_id());
            $this->success($content, 'Contenu généré avec succès.');
        } catch (\Throwable $e) {
            $this->error('Erreur IA : ' . $e->getMessage());
        }
    }

    // ─── Génération quiz ──────────────────────────────────────────────────────

    public function generateQuiz(string $id): void
    {
        $courseId     = (int) $id;
        $course       = $this->courses->findWithProfessor($courseId);
        $numQuestions = (int) $this->input('num_questions', 5);

        if (!$course) {
            $this->error('Cours introuvable', 404);
            return;
        }

        $tenantModel = new \App\Models\TenantModel();
        if (!$tenantModel->canUseAI(tenant_id())) {
            $this->error('Quota IA atteint.', 429);
            return;
        }

        try {
            $aiService  = new \App\Services\AI\GroqService();
            $questions  = $aiService->generateQuiz(
                $course['title'],
                $course['description'] ?? '',
                $numQuestions
            );

            if (empty($questions)) {
                $this->error('Impossible de générer le quiz. Réessayez.');
                return;
            }

            // Sauvegarder le quiz
            $db     = \App\Models\Database::getInstance();
            $quizId = (int) $db->prepare(
                "INSERT INTO quizzes (tenant_id, course_id, created_by, title, is_active, created_at)
                 VALUES (?, ?, ?, ?, 1, NOW())"
            )->execute([tenant_id(), $courseId, auth_id(),
                "Quiz — {$course['code']} — " . date('d/m/Y')])
            && (int) $db->lastInsertId();

            // Fallback si lastInsertId non disponible
            if (!$quizId) {
                $quizId = (int) $db->query("SELECT LAST_INSERT_ID()")->fetchColumn();
            }

            foreach ($questions as $q) {
                if (!isset($q['question'], $q['options']) || count($q['options']) < 4) continue;
                $db->prepare(
                    "INSERT INTO quiz_questions (quiz_id, question, option_a, option_b, option_c, option_d, correct, explanation)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                )->execute([
                    $quizId,
                    $q['question'],
                    $q['options'][0] ?? '',
                    $q['options'][1] ?? '',
                    $q['options'][2] ?? '',
                    $q['options'][3] ?? '',
                    $q['correct']    ?? 'a',
                    $q['explanation'] ?? '',
                ]);
            }

            $tenantModel->incrementAiCalls(tenant_id());
            $this->success(['quiz_id' => $quizId, 'questions' => count($questions)], 'Quiz généré.');
        } catch (\Throwable $e) {
            $this->error('Erreur IA : ' . $e->getMessage());
        }
    }

    // ─── API : récupérer un quiz ───────────────────────────────────────────────

    public function getQuiz(string $id): void
    {
        $quizId = (int) $id;
        $db     = \App\Models\Database::getInstance();

        $quiz = $db->prepare("SELECT * FROM quizzes WHERE id = ? AND tenant_id = ?")->execute([$quizId, tenant_id()]);
        $quiz = $db->prepare("SELECT * FROM quizzes WHERE id = ? AND tenant_id = ?")->execute([$quizId, tenant_id()]);

        $quizData = $db->prepare("SELECT q.*, qq.* FROM quizzes q
            JOIN quiz_questions qq ON qq.quiz_id = q.id
            WHERE q.id = ? AND q.tenant_id = ?");
        $quizData->execute([$quizId, tenant_id()]);

        $questions = $db->prepare(
            "SELECT id, question, option_a, option_b, option_c, option_d
             FROM quiz_questions WHERE quiz_id = ? ORDER BY position, id"
        );
        $questions->execute([$quizId]);

        $this->json([
            'quiz_id'   => $quizId,
            'questions' => $questions->fetchAll(\PDO::FETCH_ASSOC),
        ]);
    }

    // ─── API : soumettre un quiz ──────────────────────────────────────────────

    public function submitQuiz(string $id): void
    {
        $quizId  = (int) $id;
        $answers = $this->input('answers') ?? [];
        $db      = \App\Models\Database::getInstance();

        $questions = $db->prepare(
            "SELECT id, correct FROM quiz_questions WHERE quiz_id = ?"
        );
        $questions->execute([$quizId]);
        $questions = $questions->fetchAll(\PDO::FETCH_ASSOC);

        $score = 0;
        foreach ($questions as $q) {
            if (isset($answers[$q['id']]) && $answers[$q['id']] === $q['correct']) {
                $score++;
            }
        }

        $total      = count($questions);
        $percentage = $total > 0 ? round($score / $total * 100, 1) : 0;
        $passed     = $percentage >= 50;

        // Enregistrer la tentative
        $stuModel = new StudentModel();
        $stuData  = $stuModel->findByUserId(auth_id());
        if ($stuData) {
            $db->prepare(
                "INSERT INTO quiz_attempts (tenant_id, quiz_id, student_id, answers, score, max_score, percentage, passed, started_at, finished_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())"
            )->execute([
                tenant_id(), $quizId, $stuData['id'],
                json_encode($answers), $score, $total,
                $percentage, $passed ? 1 : 0,
            ]);

            // XP si réussi
            if ($passed) {
                $userModel = new \App\Models\UserModel();
                $userModel->addXP(auth_id(), (int) ($percentage / 10) * 5, "quiz:$quizId");
            }
        }

        $this->json(compact('score', 'total', 'percentage', 'passed'));
    }

    // ─── Helper log ───────────────────────────────────────────────────────────

    private function log(string $action, int $subjectId): void
    {
        try {
            $db = \App\Models\Database::getInstance();
            $db->prepare(
                "INSERT INTO activity_logs (tenant_id, user_id, action, subject, subject_id, ip_address, created_at)
                 VALUES (?, ?, ?, 'course', ?, ?, NOW())"
            )->execute([tenant_id(), auth_id(), $action, $subjectId, $_SERVER['REMOTE_ADDR'] ?? '']);
        } catch (\Throwable) {}
    }
}
