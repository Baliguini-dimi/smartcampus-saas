<?php
/**
 * SmartCampus — Layout Auth
 * Utilisé pour login, register, forgot password
 */
$appName = app_name();
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?><?= e($appName) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">

  <style>
    /* Particules décoratives dans le panneau gauche */
    .auth-particle {
      position: absolute;
      border-radius: 50%;
      opacity: .15;
      animation: float linear infinite;
    }
    @keyframes float {
      0%   { transform: translateY(0) rotate(0deg); }
      100% { transform: translateY(-100vh) rotate(360deg); }
    }
    .auth-features { list-style: none; margin-top: 2rem; }
    .auth-features li {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 0;
      font-size: .9rem;
      opacity: .9;
      border-bottom: 1px solid rgba(255,255,255,.08);
    }
    .auth-features li i { color: var(--c-gold); width: 20px; }
    .auth-form-card {
      background: var(--c-surface);
      border: 1px solid var(--c-border);
      border-radius: var(--r-xl);
      padding: 2.5rem;
      box-shadow: var(--shadow-lg);
    }
    .auth-divider {
      display: flex; align-items: center; gap: 1rem;
      color: var(--c-text-light); font-size: .8rem;
      margin: 1.5rem 0;
    }
    .auth-divider::before,
    .auth-divider::after {
      content: ''; flex: 1;
      height: 1px; background: var(--c-border);
    }
  </style>
</head>
<body style="padding-top:0">

<div class="sc-auth-layout">

  <!-- ─── Panneau gauche (branding) ──────────────────────────── -->
  <div class="sc-auth-left">

    <!-- Particules décoratives -->
    <div class="auth-particle" style="width:80px;height:80px;background:var(--c-gold);top:10%;left:5%;animation-duration:18s;animation-delay:-5s"></div>
    <div class="auth-particle" style="width:40px;height:40px;background:#fff;top:60%;left:80%;animation-duration:12s;animation-delay:-2s"></div>
    <div class="auth-particle" style="width:60px;height:60px;background:var(--c-gold);top:80%;left:20%;animation-duration:22s;animation-delay:-8s"></div>

    <!-- Logo -->
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:2.5rem;z-index:1">
      <div class="sc-navbar__brand-icon" style="width:52px;height:52px;font-size:1.4rem">
        <i class="fas fa-graduation-cap"></i>
      </div>
      <div>
        <div style="font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:#fff">
          Smart<span style="color:var(--c-gold)">Campus</span>
        </div>
        <div style="font-size:.75rem;color:rgba(255,255,255,.6);letter-spacing:.1em;text-transform:uppercase">
          Plateforme académique SaaS
        </div>
      </div>
    </div>

    <!-- Tagline -->
    <h2 style="font-family:var(--font-display);font-size:1.8rem;font-weight:700;line-height:1.3;margin-bottom:1rem;z-index:1;text-align:center">
      La plateforme éducative<br>
      <span style="color:var(--c-gold)">pensée pour l'Afrique</span>
    </h2>
    <p style="color:rgba(255,255,255,.7);font-size:.9rem;text-align:center;max-width:320px;z-index:1">
      Gérez votre établissement, automatisez les tâches et propulsez la réussite de vos étudiants grâce à l'IA.
    </p>

    <!-- Features -->
    <ul class="auth-features" style="z-index:1;width:100%;max-width:340px">
      <li><i class="fas fa-robot"></i> Assistant IA pédagogique intégré</li>
      <li><i class="fas fa-chart-line"></i> Analytics et rapports en temps réel</li>
      <li><i class="fas fa-trophy"></i> Gamification et engagement étudiant</li>
      <li><i class="fas fa-mobile-alt"></i> Accessible sur tous les appareils</li>
      <li><i class="fas fa-lock"></i> Sécurité et isolation des données</li>
    </ul>

    <!-- Stats -->
    <div style="display:flex;gap:2rem;margin-top:2rem;z-index:1">
      <div style="text-align:center">
        <div style="font-family:var(--font-display);font-size:1.5rem;font-weight:800;color:var(--c-gold)">50+</div>
        <div style="font-size:.72rem;color:rgba(255,255,255,.6)">Établissements</div>
      </div>
      <div style="text-align:center">
        <div style="font-family:var(--font-display);font-size:1.5rem;font-weight:800;color:var(--c-gold)">10k+</div>
        <div style="font-size:.72rem;color:rgba(255,255,255,.6)">Étudiants</div>
      </div>
      <div style="text-align:center">
        <div style="font-family:var(--font-display);font-size:1.5rem;font-weight:800;color:var(--c-gold)">99%</div>
        <div style="font-size:.72rem;color:rgba(255,255,255,.6)">Satisfaction</div>
      </div>
    </div>
  </div>

  <!-- ─── Panneau droit (formulaire) ─────────────────────────── -->
  <div class="sc-auth-right">
    <div class="sc-auth-box">

      <!-- Flash messages -->
      <?= flash_messages() ?>

      <!-- Contenu de la vue (formulaire) -->
      <?= $content ?>

    </div>
  </div>

</div>

<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
