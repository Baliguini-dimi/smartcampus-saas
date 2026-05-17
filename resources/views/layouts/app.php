<?php
/**
 * SmartCampus — Layout principal
 * Utilisé par toutes les pages après authentification
 */
$user      = auth();
$role      = auth_role();
$tenantId  = tenant_id();
$initials  = strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? '', 0, 1));
$unreadCount = 0; // sera chargé en AJAX
$appName   = app_name();
?>
<!DOCTYPE html>
<html lang="fr" data-theme="<?= $user['preferences']['theme'] ?? 'light' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= csrf_token() ?>">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?><?= e($appName) ?></title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">

  <!-- Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <!-- CSS -->
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <?php if (isset($extraCss)): ?>
    <?php foreach ($extraCss as $css): ?>
      <link rel="stylesheet" href="<?= asset("css/$css") ?>">
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- Favicon -->
  <link rel="icon" type="image/png" href="<?= asset('img/favicon.png') ?>">
</head>
<body>

<!-- ═══ NAVBAR ════════════════════════════════════════════════════ -->
<nav class="sc-navbar">

  <!-- Toggle sidebar mobile -->
  <button class="sc-sidebar-toggle me-3" id="sidebarToggle" aria-label="Menu">
    <i class="fas fa-bars"></i>
  </button>

  <!-- Brand -->
  <a href="<?= url('dashboard') ?>" class="sc-navbar__brand">
    <div class="sc-navbar__brand-icon">
      <i class="fas fa-graduation-cap"></i>
    </div>
    <span class="sc-navbar__brand-text d-none d-md-block">
      Smart<span>Campus</span>
    </span>
  </a>

  <!-- Actions droite -->
  <div class="sc-navbar__actions">

    <!-- Recherche rapide -->
    <button class="sc-notif-btn d-none d-md-flex" id="quickSearchBtn" aria-label="Recherche">
      <i class="fas fa-search"></i>
    </button>

    <!-- Notifications -->
    <button class="sc-notif-btn" id="notifBtn" aria-label="Notifications">
      <i class="fas fa-bell"></i>
      <span class="sc-notif-badge" id="notifCount" style="display:none">0</span>
    </button>

    <!-- Dropdown utilisateur -->
    <div class="sc-user-dropdown" id="userDropdown">
      <div style="cursor:pointer" id="userDropdownTrigger">
        <?php if (!empty($user['avatar'])): ?>
          <img src="<?= e($user['avatar']) ?>" alt="Avatar" class="sc-navbar__avatar">
        <?php else: ?>
          <div class="sc-navbar__avatar-placeholder"><?= $initials ?></div>
        <?php endif; ?>
      </div>

      <div class="sc-user-dropdown__menu">
        <div class="sc-user-dropdown__header">
          <div class="sc-user-dropdown__name"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></div>
          <div class="sc-user-dropdown__role"><?= e(ucfirst($role)) ?></div>
        </div>
        <a href="<?= url('profile') ?>" class="sc-user-dropdown__item">
          <i class="fas fa-user-cog"></i> Mon profil
        </a>
        <?php if (has_any_role(['admin', 'super_admin'])): ?>
        <a href="<?= url($role === 'super_admin' ? 'super' : 'admin') ?>" class="sc-user-dropdown__item">
          <i class="fas fa-cog"></i> Administration
        </a>
        <?php endif; ?>
        <a href="<?= url('profile') ?>#preferences" class="sc-user-dropdown__item">
          <i class="fas fa-sliders-h"></i> Préférences
        </a>
        <hr style="margin:4px 0; border-color:var(--c-border)">
        <a href="<?= url('logout') ?>" class="sc-user-dropdown__item danger">
          <i class="fas fa-sign-out-alt"></i> Déconnexion
        </a>
      </div>
    </div>

  </div>
</nav>

<!-- ═══ SIDEBAR ══════════════════════════════════════════════════ -->
<div class="sc-sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sc-sidebar" id="sidebar">

  <!-- Navigation principale -->
  <div class="sc-sidebar__section">
    <div class="sc-sidebar__label">Principal</div>

    <a href="<?= url('dashboard') ?>" class="sc-nav-item <?= active_route('/dashboard') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-home"></i></div>
      <span>Tableau de bord</span>
    </a>

    <!-- Section Étudiants & Profs (admin/prof) -->
    <?php if (has_any_role(['admin', 'professor'])): ?>
    <a href="<?= url('students') ?>" class="sc-nav-item <?= active_route('/students') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-user-graduate"></i></div>
      <span>Étudiants</span>
    </a>
    <?php endif; ?>

    <?php if (has_role('admin')): ?>
    <a href="<?= url('professors') ?>" class="sc-nav-item <?= active_route('/professors') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-chalkboard-teacher"></i></div>
      <span>Professeurs</span>
    </a>
    <?php endif; ?>

    <a href="<?= url('courses') ?>" class="sc-nav-item <?= active_route('/courses') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-book-open"></i></div>
      <span>Cours</span>
    </a>

    <a href="<?= url('grades') ?>" class="sc-nav-item <?= active_route('/grades') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-chart-bar"></i></div>
      <span>Notes</span>
    </a>
  </div>

  <!-- Communication -->
  <div class="sc-sidebar__section">
    <div class="sc-sidebar__label">Communication</div>

    <a href="<?= url('messages') ?>" class="sc-nav-item <?= active_route('/messages') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-envelope"></i></div>
      <span>Messages</span>
      <span class="sc-nav-item__badge" id="msgBadge" style="display:none"></span>
    </a>

    <a href="<?= url('announcements') ?>" class="sc-nav-item <?= active_route('/announcements') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-bullhorn"></i></div>
      <span>Annonces</span>
    </a>
  </div>

  <!-- IA & Apprentissage -->
  <div class="sc-sidebar__section">
    <div class="sc-sidebar__label">IA & Apprentissage</div>

    <a href="<?= url('ai') ?>" class="sc-nav-item <?= active_route('/ai') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-robot"></i></div>
      <span>Assistant IA</span>
    </a>

    <a href="<?= url('leaderboard') ?>" class="sc-nav-item <?= active_route('/leaderboard') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-trophy"></i></div>
      <span>Classement</span>
    </a>

    <a href="<?= url('badges') ?>" class="sc-nav-item <?= active_route('/badges') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-medal"></i></div>
      <span>Mes badges</span>
    </a>
  </div>

  <!-- Admin -->
  <?php if (has_any_role(['admin', 'super_admin'])): ?>
  <div class="sc-sidebar__section">
    <div class="sc-sidebar__label">Administration</div>

    <a href="<?= url('admin') ?>" class="sc-nav-item <?= active_route('/admin') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-sliders-h"></i></div>
      <span>Admin Panel</span>
    </a>

    <?php if (has_role('admin')): ?>
    <a href="<?= url('admin/schedules') ?>" class="sc-nav-item <?= active_route('/admin/schedules') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-calendar-alt"></i></div>
      <span>Emploi du temps</span>
    </a>
    <a href="<?= url('admin/finance') ?>" class="sc-nav-item <?= active_route('/admin/finance') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-coins"></i></div>
      <span>Finance</span>
    </a>
    <?php endif; ?>

    <?php if (has_role('super_admin')): ?>
    <a href="<?= url('super') ?>" class="sc-nav-item <?= active_route('/super') ?>">
      <div class="sc-nav-item__icon"><i class="fas fa-crown"></i></div>
      <span>Super Admin</span>
    </a>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Profil en bas -->
  <div style="margin-top:auto">
    <a href="<?= url('profile') ?>" class="sc-sidebar__footer">
      <?php if (!empty($user['avatar'])): ?>
        <img src="<?= e($user['avatar']) ?>" class="sc-avatar sc-avatar--sm">
      <?php else: ?>
        <div class="sc-avatar-placeholder sc-avatar-placeholder--sm"><?= $initials ?></div>
      <?php endif; ?>
      <div class="sc-sidebar__footer-info">
        <div class="sc-sidebar__footer-name"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></div>
        <div class="sc-sidebar__footer-role"><?= e(ucfirst($role)) ?></div>
      </div>
      <i class="fas fa-chevron-right" style="color:var(--c-text-light);font-size:.7rem"></i>
    </a>
  </div>

</aside>

<!-- ═══ CONTENU PRINCIPAL ════════════════════════════════════════ -->
<main class="sc-main">

  <!-- Flash messages -->
  <?= flash_messages() ?>

  <!-- Contenu de la vue -->
  <?= $content ?>

</main>

<!-- ═══ TOASTS ════════════════════════════════════════════════════ -->
<div class="sc-toast-container" id="toastContainer"></div>

<!-- ═══ SCRIPTS ══════════════════════════════════════════════════ -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>

<?php if (isset($extraJs)): ?>
  <?php foreach ($extraJs as $js): ?>
    <script src="<?= asset("js/$js") ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>

<?php if (isset($inlineJs)): ?>
  <script><?= $inlineJs ?></script>
<?php endif; ?>

</body>
</html>
