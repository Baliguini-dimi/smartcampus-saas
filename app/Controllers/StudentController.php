<?php

namespace App\Controllers;

use App\Models\StudentModel;
use App\Models\UserModel;

class StudentController extends Controller
{
    private StudentModel $students;
    private UserModel    $users;

    public function __construct()
    {
        $this->students = new StudentModel();
        $this->users    = new UserModel();
    }

    // ─── Liste ────────────────────────────────────────────────────────────────

    public function index(): void
    {
        $search  = trim($this->input('search', ''));
        $dept    = $this->input('dept', '');
        $status  = $this->input('status', '');
        $level   = $this->input('level', '');
        $page    = max(1, (int) $this->input('page', 1));

        $result  = $this->students->list($search, $dept, $status, $level, $page, 15);
        $filters = $this->students->getFilterOptions();

        $this->view('students/index', [
            'pageTitle' => 'Étudiants',
            'students'  => $result['data'],
            'pagination'=> $result,
            'filters'   => $filters,
            'search'    => $search,
            'dept'      => $dept,
            'status'    => $status,
            'level'     => $level,
        ]);
    }

    // ─── Détail ───────────────────────────────────────────────────────────────

    public function show(string $id): void
    {
        $student = $this->students->findWithUser((int) $id);

        if (!$student) {
            flash('error', 'Étudiant introuvable.');
            $this->redirect(url('students'));
            return;
        }

        $courses  = $this->students->getCourses($student['id']);
        $stats    = $this->students->getStats($student['id']);
        $progress = $this->students->getProgressData($student['id']);

        $this->view('students/show', [
            'pageTitle' => $student['first_name'] . ' ' . $student['last_name'],
            'student'   => $student,
            'courses'   => $courses,
            'stats'     => $stats,
            'progress'  => $progress,
        ]);
    }

    // ─── Formulaire création ──────────────────────────────────────────────────

    public function create(): void
    {
        $this->view('students/create', [
            'pageTitle' => 'Ajouter un étudiant',
            'levels'    => ['L1','L2','L3','M1','M2','D1','D2','D3'],
        ]);
    }

    // ─── Enregistrement ───────────────────────────────────────────────────────

    public function store(): void
    {
        $this->validateCsrf();

        $userData = [
            'first_name' => trim($this->input('first_name', '')),
            'last_name'  => trim($this->input('last_name', '')),
            'email'      => trim(strtolower($this->input('email', ''))),
            'password'   => $this->input('password', 'SmartCampus2025!'),
            'phone'      => trim($this->input('phone', '')),
        ];

        $studentData = [
            'matricule'       => trim($this->input('matricule', '')),
            'department'      => trim($this->input('department', '')),
            'field_of_study'  => trim($this->input('field_of_study', '')),
            'level'           => $this->input('level', 'L1'),
            'academic_year'   => $this->input('academic_year', date('Y') . '-' . (date('Y') + 1)),
            'enrollment_date' => $this->input('enrollment_date', date('Y-m-d')),
            'status'          => 'active',
        ];

        // Validation
        $errors = $this->validate(
            array_merge($userData, $studentData),
            [
                'first_name' => 'required|max:100',
                'last_name'  => 'required|max:100',
                'email'      => 'required|email',
            ]
        );

        if ($errors) {
            flash('error', array_values($errors)[0]);
            $this->redirect(url('admin/students/create'));
            return;
        }

        // Email unique dans le tenant
        if ($this->users->emailExists($userData['email'], tenant_id())) {
            flash('error', 'Cette adresse email est déjà utilisée.');
            $this->redirect(url('admin/students/create'));
            return;
        }

        // Matricule unique
        if ($studentData['matricule'] && $this->students->matriculeExists($studentData['matricule'])) {
            flash('error', 'Ce matricule est déjà utilisé.');
            $this->redirect(url('admin/students/create'));
            return;
        }

        try {
            $id = $this->students->createWithUser($userData, $studentData);
            $this->log('student.created', $id);
            flash('success', 'Étudiant ' . $userData['first_name'] . ' ' . $userData['last_name'] . ' ajouté avec succès.');
            $this->redirect(url("students/$id"));
        } catch (\Throwable $e) {
            flash('error', 'Erreur lors de la création : ' . $e->getMessage());
            $this->redirect(url('admin/students/create'));
        }
    }

    // ─── Formulaire édition ───────────────────────────────────────────────────

    public function edit(string $id): void
    {
        $student = $this->students->findWithUser((int) $id);

        if (!$student) {
            flash('error', 'Étudiant introuvable.');
            $this->redirect(url('students'));
            return;
        }

        $this->view('students/edit', [
            'pageTitle' => 'Modifier ' . $student['first_name'],
            'student'   => $student,
            'levels'    => ['L1','L2','L3','M1','M2','D1','D2','D3'],
        ]);
    }

    // ─── Mise à jour ──────────────────────────────────────────────────────────

    public function update(string $id): void
    {
        $this->validateCsrf();

        $studentId = (int) $id;
        $student   = $this->students->findWithUser($studentId);

        if (!$student) {
            flash('error', 'Étudiant introuvable.');
            $this->redirect(url('students'));
            return;
        }

        $userData = array_filter([
            'first_name' => trim($this->input('first_name', '')),
            'last_name'  => trim($this->input('last_name', '')),
            'phone'      => trim($this->input('phone', '')),
        ]);

        $studentData = array_filter([
            'department'     => trim($this->input('department', '')),
            'field_of_study' => trim($this->input('field_of_study', '')),
            'level'          => $this->input('level', ''),
            'academic_year'  => $this->input('academic_year', ''),
            'status'         => $this->input('status', ''),
        ]);

        // Vérifier email si changé
        $newEmail = trim(strtolower($this->input('email', '')));
        if ($newEmail && $newEmail !== $student['email']) {
            if ($this->users->emailExists($newEmail, tenant_id(), $student['user_id'])) {
                flash('error', 'Cette adresse email est déjà utilisée.');
                $this->redirect(url("admin/students/$studentId/edit"));
                return;
            }
            $userData['email'] = $newEmail;
        }

        // Upload avatar
        if (!empty($_FILES['avatar']['name'])) {
            $path = upload_file($_FILES['avatar'], 'avatars');
            if ($path) {
                $userData['avatar'] = url($path);
            } else {
                flash('error', 'Format d\'image invalide (JPG, PNG, WebP — max 5MB).');
                $this->redirect(url("admin/students/$studentId/edit"));
                return;
            }
        }

        $this->students->updateWithUser($studentId, $userData, $studentData);
        $this->log('student.updated', $studentId);

        flash('success', 'Profil mis à jour avec succès.');
        $this->redirect(url("students/$studentId"));
    }

    // ─── Suppression ──────────────────────────────────────────────────────────

    public function destroy(string $id): void
    {
        $this->validateCsrf();

        $studentId = (int) $id;
        $student   = $this->students->findWithUser($studentId);

        if (!$student) {
            flash('error', 'Étudiant introuvable.');
            $this->redirect(url('students'));
            return;
        }

        $this->students->deleteWithUser($studentId);
        $this->log('student.deleted', $studentId);

        flash('success', 'Étudiant supprimé avec succès.');
        $this->redirect(url('students'));
    }

    // ─── Import CSV ───────────────────────────────────────────────────────────

    public function import(): void
    {
        $this->validateCsrf();

        if (empty($_FILES['csv_file']['name'])) {
            flash('error', 'Aucun fichier sélectionné.');
            $this->redirect(url('students'));
            return;
        }

        $allowed = ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'];
        if (!in_array($_FILES['csv_file']['type'], $allowed)) {
            flash('error', 'Format invalide. Utilisez un fichier CSV.');
            $this->redirect(url('students'));
            return;
        }

        $result = $this->students->importFromCSV($_FILES['csv_file']['tmp_name']);

        if ($result['success'] > 0) {
            flash('success', "{$result['success']} étudiant(s) importé(s) avec succès." .
                (count($result['errors']) ? ' ' . count($result['errors']) . ' erreur(s) ignorée(s).' : ''));
        } else {
            flash('error', 'Aucun étudiant importé. ' . implode(' | ', array_slice($result['errors'], 0, 3)));
        }

        $this->redirect(url('students'));
    }

    // ─── Export CSV ───────────────────────────────────────────────────────────

    public function export(): void
    {
        $result = $this->students->list('', '', '', '', 1, 9999);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="etudiants_' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8

        fputcsv($out, ['Matricule','Prénom','Nom','Email','Département','Niveau','Filière','Statut','Date inscription','Moyenne']);

        foreach ($result['data'] as $s) {
            fputcsv($out, [
                $s['matricule'],
                $s['first_name'],
                $s['last_name'],
                $s['email'],
                $s['department'] ?? '',
                $s['level']      ?? '',
                $s['field_of_study'] ?? '',
                $s['status'],
                $s['enrollment_date'] ?? '',
                $s['avg_grade'] ? number_format($s['avg_grade'], 2) : '',
            ]);
        }

        fclose($out);
        exit;
    }

    // ─── Helper log ───────────────────────────────────────────────────────────

    private function log(string $action, int $subjectId): void
    {
        try {
            $db = \App\Models\Database::getInstance();
            $db->prepare(
                "INSERT INTO activity_logs (tenant_id, user_id, action, subject, subject_id, ip_address, created_at)
                 VALUES (?, ?, ?, 'student', ?, ?, NOW())"
            )->execute([tenant_id(), auth_id(), $action, $subjectId, $_SERVER['REMOTE_ADDR'] ?? '']);
        } catch (\Throwable) {}
    }
}
