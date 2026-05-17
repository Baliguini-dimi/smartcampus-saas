<?php

namespace App\Controllers;

use App\Models\ProfessorModel;
use App\Models\UserModel;

class ProfessorController extends Controller
{
    private ProfessorModel $professors;
    private UserModel      $users;

    public function __construct()
    {
        $this->professors = new ProfessorModel();
        $this->users      = new UserModel();
    }

    // ─── Liste ────────────────────────────────────────────────────────────────

    public function index(): void
    {
        $search  = trim($this->input('search', ''));
        $dept    = $this->input('dept', '');
        $status  = $this->input('status', '');
        $page    = max(1, (int) $this->input('page', 1));

        $result  = $this->professors->list($search, $dept, $status, $page, 15);
        $filters = $this->professors->getFilterOptions();

        $this->view('professors/index', [
            'pageTitle'  => 'Professeurs',
            'professors' => $result['data'],
            'pagination' => $result,
            'filters'    => $filters,
            'search'     => $search,
            'dept'       => $dept,
            'status'     => $status,
        ]);
    }

    // ─── Détail ───────────────────────────────────────────────────────────────

    public function show(string $id): void
    {
        $professor = $this->professors->findWithUser((int) $id);

        if (!$professor) {
            flash('error', 'Professeur introuvable.');
            $this->redirect(url('professors'));
            return;
        }

        $courses = $this->professors->getCourses($professor['id']);
        $stats   = $this->professors->getStats($professor['id']);

        $this->view('professors/show', [
            'pageTitle' => $professor['first_name'] . ' ' . $professor['last_name'],
            'professor' => $professor,
            'courses'   => $courses,
            'stats'     => $stats,
        ]);
    }

    // ─── Formulaire création ──────────────────────────────────────────────────

    public function create(): void
    {
        $this->view('professors/create', [
            'pageTitle' => 'Ajouter un professeur',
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

        $profData = [
            'employee_id'    => trim($this->input('employee_id', '')),
            'department'     => trim($this->input('department', '')),
            'specialization' => trim($this->input('specialization', '')),
            'qualification'  => trim($this->input('qualification', '')),
            'office_location'=> trim($this->input('office_location', '')),
            'office_hours'   => trim($this->input('office_hours', '')),
            'hire_date'      => $this->input('hire_date', date('Y-m-d')),
            'status'         => 'active',
        ];

        $errors = $this->validate(
            array_merge($userData, $profData),
            [
                'first_name' => 'required|max:100',
                'last_name'  => 'required|max:100',
                'email'      => 'required|email',
            ]
        );

        if ($errors) {
            flash('error', array_values($errors)[0]);
            $this->redirect(url('admin/professors/create'));
            return;
        }

        if ($this->users->emailExists($userData['email'], tenant_id())) {
            flash('error', 'Cette adresse email est déjà utilisée.');
            $this->redirect(url('admin/professors/create'));
            return;
        }

        if ($profData['employee_id'] && $this->professors->employeeIdExists($profData['employee_id'])) {
            flash('error', 'Ce matricule employé est déjà utilisé.');
            $this->redirect(url('admin/professors/create'));
            return;
        }

        try {
            $id = $this->professors->createWithUser($userData, $profData);
            $this->log('professor.created', $id);
            flash('success', 'Professeur ' . $userData['first_name'] . ' ' . $userData['last_name'] . ' ajouté avec succès.');
            $this->redirect(url("professors/$id"));
        } catch (\Throwable $e) {
            flash('error', 'Erreur : ' . $e->getMessage());
            $this->redirect(url('admin/professors/create'));
        }
    }

    // ─── Formulaire édition ───────────────────────────────────────────────────

    public function edit(string $id): void
    {
        $professor = $this->professors->findWithUser((int) $id);

        if (!$professor) {
            flash('error', 'Professeur introuvable.');
            $this->redirect(url('professors'));
            return;
        }

        $this->view('professors/edit', [
            'pageTitle' => 'Modifier ' . $professor['first_name'],
            'professor' => $professor,
        ]);
    }

    // ─── Mise à jour ──────────────────────────────────────────────────────────

    public function update(string $id): void
    {
        $this->validateCsrf();

        $profId    = (int) $id;
        $professor = $this->professors->findWithUser($profId);

        if (!$professor) {
            flash('error', 'Professeur introuvable.');
            $this->redirect(url('professors'));
            return;
        }

        $userData = array_filter([
            'first_name' => trim($this->input('first_name', '')),
            'last_name'  => trim($this->input('last_name', '')),
            'phone'      => trim($this->input('phone', '')),
        ]);

        $profData = array_filter([
            'department'     => trim($this->input('department', '')),
            'specialization' => trim($this->input('specialization', '')),
            'qualification'  => trim($this->input('qualification', '')),
            'office_location'=> trim($this->input('office_location', '')),
            'office_hours'   => trim($this->input('office_hours', '')),
            'status'         => $this->input('status', ''),
        ], fn($v) => $v !== '');

        $newEmail = trim(strtolower($this->input('email', '')));
        if ($newEmail && $newEmail !== $professor['email']) {
            if ($this->users->emailExists($newEmail, tenant_id(), $professor['user_id'])) {
                flash('error', 'Cette adresse email est déjà utilisée.');
                $this->redirect(url("admin/professors/$profId/edit"));
                return;
            }
            $userData['email'] = $newEmail;
        }

        if (!empty($_FILES['avatar']['name'])) {
            $path = upload_file($_FILES['avatar'], 'avatars');
            if ($path) {
                $userData['avatar'] = url($path);
            }
        }

        $this->professors->updateWithUser($profId, $userData, $profData);
        $this->log('professor.updated', $profId);

        flash('success', 'Profil mis à jour avec succès.');
        $this->redirect(url("professors/$profId"));
    }

    // ─── Suppression ──────────────────────────────────────────────────────────

    public function destroy(string $id): void
    {
        $this->validateCsrf();

        $profId    = (int) $id;
        $professor = $this->professors->findWithUser($profId);

        if (!$professor) {
            flash('error', 'Professeur introuvable.');
            $this->redirect(url('professors'));
            return;
        }

        $this->professors->deleteWithUser($profId);
        $this->log('professor.deleted', $profId);

        flash('success', 'Professeur supprimé avec succès.');
        $this->redirect(url('professors'));
    }

    // ─── Helper log ───────────────────────────────────────────────────────────

    private function log(string $action, int $subjectId): void
    {
        try {
            $db = \App\Models\Database::getInstance();
            $db->prepare(
                "INSERT INTO activity_logs (tenant_id, user_id, action, subject, subject_id, ip_address, created_at)
                 VALUES (?, ?, ?, 'professor', ?, ?, NOW())"
            )->execute([tenant_id(), auth_id(), $action, $subjectId, $_SERVER['REMOTE_ADDR'] ?? '']);
        } catch (\Throwable) {}
    }
}
