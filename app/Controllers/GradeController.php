<?php

namespace App\Controllers;

use App\Models\GradeModel;
use App\Models\CourseModel;
use App\Models\StudentModel;

class GradeController extends Controller
{
    private GradeModel   $grades;
    private CourseModel  $courses;
    private StudentModel $students;

    public function __construct()
    {
        $this->grades   = new GradeModel();
        $this->courses  = new CourseModel();
        $this->students = new StudentModel();
    }

    // ─── Vue étudiant : mes notes ──────────────────────────────────────────────

    public function myGrades(): void
    {
        $stuData = $this->students->findByUserId(auth_id());

        if (!$stuData) {
            flash('error', 'Profil étudiant introuvable.');
            $this->redirect(url('dashboard'));
            return;
        }

        $grouped  = $this->grades->getByStudentGrouped($stuData['id']);
        $stats    = $this->grades->getGlobalStats();
        $bulletin = $this->grades->getBulletinData($stuData['id']);

        $this->view('grades/my_grades', [
            'pageTitle' => 'Mes notes',
            'student'   => $stuData,
            'grouped'   => $grouped,
            'bulletin'  => $bulletin,
        ]);
    }

    // ─── Vue admin : index général ────────────────────────────────────────────

    public function index(): void
    {
        $courseId = (int) $this->input('course_id', 0);
        $courses  = $this->courses->list('', '', '', '', 'active', 1, 200);

        $gradeData = [];
        $course    = null;

        if ($courseId) {
            $course    = $this->courses->findWithProfessor($courseId);
            $gradeData = $this->grades->getByCourse($courseId);
        }

        $this->view('grades/index', [
            'pageTitle' => 'Gestion des Notes',
            'courses'   => $courses['data'],
            'courseId'  => $courseId,
            'course'    => $course,
            'gradeData' => $gradeData,
        ]);
    }

    // ─── Vue prof/admin : notes d'un cours ───────────────────────────────────

    public function byCourse(string $id): void
    {
        $courseId = (int) $id;
        $course   = $this->courses->findWithProfessor($courseId);

        if (!$course) {
            flash('error', 'Cours introuvable.');
            $this->redirect(url('grades'));
            return;
        }

        // Vérifier que le prof n'accède qu'à ses propres cours
        if (has_role('professor')) {
            $db   = \App\Models\Database::getInstance();
            $prof = $db->prepare("SELECT id FROM professors WHERE user_id = ? AND tenant_id = ?");
            $prof->execute([auth_id(), tenant_id()]);
            $profData = $prof->fetch(\PDO::FETCH_ASSOC);

            if (!$profData || $course['professor_id'] != $profData['id']) {
                flash('error', 'Vous n\'êtes pas le professeur de ce cours.');
                $this->redirect(url('dashboard'));
                return;
            }
        }

        $gradeData = $this->grades->getByCourse($courseId);
        $stats     = $this->courses->getStats($courseId);

        $this->view('grades/course', [
            'pageTitle' => 'Notes — ' . $course['code'],
            'course'    => $course,
            'gradeData' => $gradeData,
            'stats'     => $stats,
        ]);
    }

    // ─── Sauvegarde note unique ───────────────────────────────────────────────

    public function save(): void
    {
        $this->validateCsrf();

        $courseId  = (int) $this->input('course_id');
        $studentId = (int) $this->input('student_id');

        if (!$courseId || !$studentId) {
            $this->error('Données manquantes.');
            return;
        }

        $enrollment = $this->grades->fetchOne(
            "SELECT id FROM enrollments WHERE course_id = ? AND student_id = ? AND tenant_id = ?",
            [$courseId, $studentId, tenant_id()]
        );

        $result = $this->grades->saveGrade([
            'course_id'         => $courseId,
            'student_id'        => $studentId,
            'enrollment_id'     => $enrollment['id'] ?? null,
            'professor_id'      => (int) $this->input('professor_id') ?: null,
            'assignment_score'  => $this->input('assignment') !== '' ? (float) $this->input('assignment') : null,
            'midterm_score'     => $this->input('midterm')    !== '' ? (float) $this->input('midterm')    : null,
            'final_score'       => $this->input('final')      !== '' ? (float) $this->input('final')      : null,
            'bonus_score'       => $this->input('bonus')      !== '' ? (float) $this->input('bonus')      : null,
            'assignment_weight' => (int) $this->input('assignment_weight', 20),
            'midterm_weight'    => (int) $this->input('midterm_weight',    30),
            'final_weight'      => (int) $this->input('final_weight',      50),
            'comments'          => $this->input('comments', ''),
        ]);

        if ($result) {
            $this->grades->updateStudentGPA($studentId);
            $this->log('grade.saved', $courseId, $studentId);

            if ($this->isAjax()) {
                $grade = $this->grades->findByCourseAndStudent($courseId, $studentId);
                $this->success([
                    'average_score' => $grade['average_score'],
                    'letter_grade'  => $grade['letter_grade'],
                    'mention'       => $grade['mention'],
                ], 'Note sauvegardée.');
            } else {
                flash('success', 'Note enregistrée.');
                $this->redirect(url("grades/course/$courseId"));
            }
        } else {
            $this->error('Erreur lors de la sauvegarde.');
        }
    }

    // ─── Sauvegarde en masse ──────────────────────────────────────────────────

    public function bulkSave(): void
    {
        $this->validateCsrf();

        $courseId = (int) $this->input('course_id');
        $grades   = $_POST['grades'] ?? [];

        if (!$courseId || empty($grades)) {
            $this->error('Données manquantes.');
            return;
        }

        $profId = null;
        if (has_role('professor')) {
            $db   = \App\Models\Database::getInstance();
            $stmt = $db->prepare("SELECT id FROM professors WHERE user_id = ? AND tenant_id = ?");
            $stmt->execute([auth_id(), tenant_id()]);
            $profData = $stmt->fetch(\PDO::FETCH_ASSOC);
            $profId   = $profData['id'] ?? null;
        }

        // Injecter professor_id dans chaque note
        foreach ($grades as &$g) {
            $g['professor_id'] = $profId;
        }

        $result = $this->grades->bulkSave($courseId, $grades);
        $this->log('grade.bulk_saved', $courseId, 0);

        if ($this->isAjax()) {
            $this->success($result, "{$result['saved']} note(s) sauvegardée(s).");
        } else {
            flash('success', "{$result['saved']} note(s) enregistrée(s)" .
                (count($result['errors']) ? ' — ' . count($result['errors']) . ' erreur(s).' : '.'));
            $this->redirect(url("grades/course/$courseId"));
        }
    }

    // ─── Validation des notes ─────────────────────────────────────────────────

    public function validate(): void
    {
        $this->validateCsrf();

        $courseId = (int) $this->input('course_id');
        $count    = $this->grades->validateCourse($courseId);

        flash('success', "$count note(s) validée(s) définitivement.");
        $this->redirect(url("grades/course/$courseId"));
    }

    // ─── Bulletin PDF ─────────────────────────────────────────────────────────

    public function exportBulletin(string $id): void
    {
        $studentId = (int) $id;
        $bulletin  = $this->grades->getBulletinData($studentId);

        if (empty($bulletin)) {
            flash('error', 'Étudiant introuvable.');
            $this->redirect(url('students'));
            return;
        }

        // Vérifier accès : admin, prof, ou l'étudiant lui-même
        if (has_role('student')) {
            $stuData = $this->students->findByUserId(auth_id());
            if (!$stuData || $stuData['id'] !== $studentId) {
                flash('error', 'Accès non autorisé.');
                $this->redirect(url('grades'));
                return;
            }
        }

        // Charger infos tenant
        $tenantModel = new \App\Models\TenantModel();
        $tenant      = $tenantModel->findById(tenant_id());

        $this->view('grades/bulletin', [
            'pageTitle' => 'Bulletin — ' . $bulletin['student']['first_name'],
            'bulletin'  => $bulletin,
            'tenant'    => $tenant,
        ]);
    }

    // ─── Présences ────────────────────────────────────────────────────────────

    public function saveAttendance(): void
    {
        $this->validateCsrf();

        $courseId    = (int) $this->input('course_id');
        $sessionDate = $this->input('session_date', date('Y-m-d'));
        $attendances = $_POST['attendance'] ?? [];

        $db = \App\Models\Database::getInstance();

        $saved = 0;
        foreach ($attendances as $studentId => $status) {
            $studentId = (int) $studentId;
            if (!in_array($status, ['present','absent','late','excused'])) continue;

            // Upsert
            $db->prepare(
                "INSERT INTO attendance (tenant_id, course_id, student_id, session_date, status, noted_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE status = VALUES(status), noted_by = VALUES(noted_by)"
            )->execute([tenant_id(), $courseId, $studentId, $sessionDate, $status, auth_id()]);

            $saved++;
        }

        $this->success(['saved' => $saved], "$saved présence(s) enregistrée(s).");
    }

    public function getAttendance(string $courseId): void
    {
        $date = $this->input('date', date('Y-m-d'));

        $data = $this->grades->fetchAll(
            "SELECT a.student_id, a.status, a.session_date
             FROM attendance a
             WHERE a.course_id = ? AND a.session_date = ? AND a.tenant_id = ?",
            [(int) $courseId, $date, tenant_id()]
        );

        $this->json($data);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function log(string $action, int $courseId, int $studentId): void
    {
        try {
            $db = \App\Models\Database::getInstance();
            $db->prepare(
                "INSERT INTO activity_logs (tenant_id, user_id, action, subject, subject_id, description, ip_address, created_at)
                 VALUES (?, ?, ?, 'grade', ?, ?, ?, NOW())"
            )->execute([
                tenant_id(), auth_id(), $action, $courseId,
                "course:$courseId student:$studentId",
                $_SERVER['REMOTE_ADDR'] ?? '',
            ]);
        } catch (\Throwable) {}
    }
}
