<?php
/**
 * SmartCampus — Routes Web
 * Toutes les routes de l'application
 */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\StudentController;
use App\Controllers\ProfessorController;
use App\Controllers\CourseController;
use App\Controllers\GradeController;
use App\Controllers\MessageController;
use App\Controllers\AnnouncementController;
use App\Controllers\AiController;
use App\Controllers\GamificationController;
use App\Controllers\ProfileController;
use App\Controllers\AdminController;
use App\Controllers\SuperAdminController;

// ─── Publiques (sans auth) ────────────────────────────────────────────────────

$router->get('/', [AuthController::class, 'landing']);

$router->group(['prefix' => '/auth', 'middleware' => ['guest']], function ($r) {
    $r->get('/login',    [AuthController::class, 'loginForm']);
    $r->post('/login',   [AuthController::class, 'login']);
    $r->get('/register', [AuthController::class, 'registerForm']);
    $r->post('/register',[AuthController::class, 'register']);
    $r->get('/forgot',   [AuthController::class, 'forgotForm']);
    $r->post('/forgot',  [AuthController::class, 'forgot']);
    $r->get('/reset/{token}',  [AuthController::class, 'resetForm']);
    $r->post('/reset/{token}', [AuthController::class, 'reset']);
});

$router->get('/logout', [AuthController::class, 'logout'], ['auth']);

// ─── Espace authentifié (tous rôles) ─────────────────────────────────────────

$router->group(['middleware' => ['auth', 'tenant']], function ($r) {

    // Dashboard
    $r->get('/dashboard', [DashboardController::class, 'index']);

    // Profil
    $r->get('/profile',         [ProfileController::class, 'index']);
    $r->post('/profile/update', [ProfileController::class, 'update']);
    $r->post('/profile/avatar', [ProfileController::class, 'avatar']);
    $r->post('/profile/password', [ProfileController::class, 'changePassword']);

    // Cours
    $r->get('/courses',          [CourseController::class, 'index']);
    $r->get('/courses/{id}',     [CourseController::class, 'show']);

    // Notes
    $r->get('/grades',     [GradeController::class, 'index']);
    $r->get('/grades/my',  [GradeController::class, 'myGrades']);

    // Messages
    $r->get('/messages',              [MessageController::class, 'index']);
    $r->get('/messages/{id}',         [MessageController::class, 'show']);
    $r->post('/messages/send',        [MessageController::class, 'send']);
    $r->post('/messages/{id}/reply',  [MessageController::class, 'reply']);
    $r->post('/messages/{id}/read',   [MessageController::class, 'markRead']);
    $r->get('/messages/unread-count', [MessageController::class, 'unreadCount']);

    // Annonces
    $r->get('/announcements',     [AnnouncementController::class, 'index']);
    $r->get('/announcements/{id}',[AnnouncementController::class, 'show']);

    // Assistant IA
    $r->get('/ai',                    [AiController::class, 'index']);
    $r->post('/ai/chat',              [AiController::class, 'chat']);
    $r->get('/ai/conversations',      [AiController::class, 'conversations']);
    $r->get('/ai/conversations/{id}', [AiController::class, 'conversation']);
    $r->delete('/ai/conversations/{id}', [AiController::class, 'deleteConversation']);

    // Gamification
    $r->get('/badges',      [GamificationController::class, 'badges']);
    $r->get('/leaderboard', [GamificationController::class, 'leaderboard']);
    $r->get('/my-progress', [GamificationController::class, 'myProgress']);
});

// ─── Espace Professeur + Admin ────────────────────────────────────────────────

$router->group(['middleware' => ['auth', 'tenant', 'professor']], function ($r) {

    // Gestion des étudiants (lecture)
    $r->get('/students',         [StudentController::class, 'index']);
    $r->get('/students/{id}',    [StudentController::class, 'show']);

    // Saisie des notes
    $r->get('/grades/course/{id}',   [GradeController::class, 'byCourse']);
    $r->post('/grades/save',         [GradeController::class, 'save']);
    $r->post('/grades/bulk',         [GradeController::class, 'bulkSave']);
    $r->post('/grades/validate',     [GradeController::class, 'validate']);

    // Gestion des cours (pour prof : les siens)
    $r->get('/courses/mine',         [CourseController::class, 'mine']);

    // Annonces (créer)
    $r->post('/announcements',       [AnnouncementController::class, 'store']);

    // Quiz
    $r->post('/courses/{id}/generate-content', [CourseController::class, 'generateContent']);
    $r->post('/courses/{id}/generate-quiz',    [CourseController::class, 'generateQuiz']);
    $r->get('/courses/{id}/quizzes',           [CourseController::class, 'quizzes']);
});

// ─── Espace Admin ─────────────────────────────────────────────────────────────

$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'tenant', 'admin']], function ($r) {

    // Dashboard admin
    $r->get('/', [AdminController::class, 'index']);

    // Étudiants
    $r->get('/students',              [StudentController::class, 'index']);
    $r->get('/students/create',       [StudentController::class, 'create']);
    $r->post('/students',             [StudentController::class, 'store']);
    $r->get('/students/{id}/edit',    [StudentController::class, 'edit']);
    $r->post('/students/{id}',        [StudentController::class, 'update']);
    $r->delete('/students/{id}',      [StudentController::class, 'destroy']);
    $r->post('/students/import',      [StudentController::class, 'import']);
    $r->get('/students/export',       [StudentController::class, 'export']);

    // Professeurs
    $r->get('/professors',            [ProfessorController::class, 'index']);
    $r->get('/professors/create',     [ProfessorController::class, 'create']);
    $r->post('/professors',           [ProfessorController::class, 'store']);
    $r->get('/professors/{id}/edit',  [ProfessorController::class, 'edit']);
    $r->post('/professors/{id}',      [ProfessorController::class, 'update']);
    $r->delete('/professors/{id}',    [ProfessorController::class, 'destroy']);

    // Cours
    $r->get('/courses',               [CourseController::class, 'index']);
    $r->get('/courses/create',        [CourseController::class, 'create']);
    $r->post('/courses',              [CourseController::class, 'store']);
    $r->get('/courses/{id}/edit',     [CourseController::class, 'edit']);
    $r->post('/courses/{id}',         [CourseController::class, 'update']);
    $r->delete('/courses/{id}',       [CourseController::class, 'destroy']);

    // Notes
    $r->get('/grades',                [GradeController::class, 'adminIndex']);
    $r->get('/grades/export/{id}',    [GradeController::class, 'exportBulletin']);

    // Annonces
    $r->get('/announcements',         [AnnouncementController::class, 'adminIndex']);
    $r->post('/announcements',        [AnnouncementController::class, 'store']);
    $r->delete('/announcements/{id}', [AnnouncementController::class, 'destroy']);

    // Paramètres
    $r->get('/settings',              [AdminController::class, 'settings']);
    $r->post('/settings',             [AdminController::class, 'updateSettings']);

    // Logs
    $r->get('/logs',                  [AdminController::class, 'logs']);

    // Finance
    $r->get('/finance',               [AdminController::class, 'finance']);
    $r->get('/finance/payments',      [AdminController::class, 'payments']);

    // Emploi du temps
    $r->get('/schedules',             [AdminController::class, 'schedules']);
    $r->post('/schedules',            [AdminController::class, 'saveSchedule']);
});

// ─── Espace Super Admin ───────────────────────────────────────────────────────

$router->group(['prefix' => '/super', 'middleware' => ['auth', 'super_admin']], function ($r) {

    $r->get('/',                      [SuperAdminController::class, 'index']);

    // Tenants (établissements)
    $r->get('/tenants',               [SuperAdminController::class, 'tenants']);
    $r->get('/tenants/create',        [SuperAdminController::class, 'createTenant']);
    $r->post('/tenants',              [SuperAdminController::class, 'storeTenant']);
    $r->get('/tenants/{id}',          [SuperAdminController::class, 'showTenant']);
    $r->post('/tenants/{id}/suspend', [SuperAdminController::class, 'suspendTenant']);
    $r->post('/tenants/{id}/activate',[SuperAdminController::class, 'activateTenant']);
    $r->post('/tenants/{id}/impersonate', [SuperAdminController::class, 'impersonate']);

    // Plans & Abonnements
    $r->get('/plans',                 [SuperAdminController::class, 'plans']);
    $r->post('/plans',                [SuperAdminController::class, 'savePlan']);

    // Analytics global
    $r->get('/analytics',             [SuperAdminController::class, 'analytics']);

    // Facturation
    $r->get('/billing',               [SuperAdminController::class, 'billing']);

    // Logs système
    $r->get('/logs',                  [SuperAdminController::class, 'logs']);
});

// ─── API AJAX (JSON) ──────────────────────────────────────────────────────────

$router->group(['prefix' => '/api', 'middleware' => ['auth']], function ($r) {

    // Recherche utilisateurs (pour messagerie)
    $r->get('/users/search',          [MessageController::class, 'searchUsers']);

    // Stats dashboard (polling)
    $r->get('/stats',                 [DashboardController::class, 'stats']);

    // Notifications
    $r->get('/notifications',         [DashboardController::class, 'notifications']);
    $r->post('/notifications/{id}/read', [DashboardController::class, 'readNotification']);

    // Quiz
    $r->get('/quizzes/{id}',          [CourseController::class, 'getQuiz']);
    $r->post('/quizzes/{id}/submit',  [CourseController::class, 'submitQuiz']);

    // Présences
    $r->post('/attendance',           [GradeController::class, 'saveAttendance']);
    $r->get('/attendance/{courseId}', [GradeController::class, 'getAttendance']);
});
