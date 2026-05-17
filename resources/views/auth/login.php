<?php /** @var string $pageTitle */ ?>

<div class="auth-form-card">

  <!-- Header -->
  <div style="margin-bottom:var(--space-8)">
    <h1 class="sc-auth-box__title">Bon retour 👋</h1>
    <p class="sc-auth-box__subtitle">Connectez-vous à votre espace SmartCampus</p>
  </div>

  <!-- Formulaire -->
  <form action="<?= url('auth/login') ?>" method="POST" data-loading>
    <?= csrf_field() ?>

    <div class="sc-form-group">
      <label class="sc-label" for="email">
        Adresse email <span class="required">*</span>
      </label>
      <div class="sc-input-group">
        <i class="fas fa-envelope sc-input-group__icon"></i>
        <input
          type="email"
          id="email"
          name="email"
          class="sc-input"
          placeholder="vous@etablissement.ci"
          value="<?= e($_GET['email'] ?? '') ?>"
          autocomplete="email"
          required
          autofocus
        >
      </div>
    </div>

    <div class="sc-form-group">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--space-2)">
        <label class="sc-label" for="password" style="margin-bottom:0">
          Mot de passe <span class="required">*</span>
        </label>
        <a href="<?= url('auth/forgot') ?>" style="font-size:.8rem;color:var(--c-navy-light)">
          Mot de passe oublié ?
        </a>
      </div>
      <div class="sc-input-group" style="position:relative">
        <i class="fas fa-lock sc-input-group__icon"></i>
        <input
          type="password"
          id="password"
          name="password"
          class="sc-input"
          placeholder="••••••••"
          autocomplete="current-password"
          required
          style="padding-right:44px"
        >
        <button type="button" id="togglePassword"
          style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--c-text-muted);cursor:pointer;padding:4px">
          <i class="fas fa-eye" id="eyeIcon"></i>
        </button>
      </div>
    </div>

    <!-- Remember me -->
    <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-6)">
      <input type="checkbox" id="remember" name="remember" value="1"
        style="width:16px;height:16px;accent-color:var(--c-navy);cursor:pointer">
      <label for="remember" style="font-size:.875rem;color:var(--c-text-muted);cursor:pointer;margin:0">
        Se souvenir de moi pendant 30 jours
      </label>
    </div>

    <button type="submit" class="sc-btn sc-btn--primary sc-btn--full sc-btn--lg"
      data-loading-text="Connexion en cours...">
      <i class="fas fa-sign-in-alt"></i>
      Se connecter
    </button>
  </form>

  <!-- Divider -->
  <div class="auth-divider">ou</div>

  <!-- Lien inscription -->
  <div style="text-align:center;font-size:.875rem;color:var(--c-text-muted)">
    Pas encore de compte ?
    <a href="<?= url('auth/register') ?>" style="color:var(--c-navy);font-weight:600">
      Créer un compte
    </a>
  </div>

  <?php if (isset($_GET['expired'])): ?>
    <div class="sc-alert sc-alert--warning" style="margin-top:var(--space-4)" data-auto-dismiss>
      <i class="fas fa-clock sc-alert__icon"></i>
      <span>Votre session a expiré. Veuillez vous reconnecter.</span>
    </div>
  <?php endif; ?>

  <?php if (isset($_GET['error'])): ?>
    <?php $errMsg = match($_GET['error']) {
      'no_tenant'  => 'Aucun établissement associé à ce compte.',
      'suspended'  => 'Votre établissement est suspendu. Contactez SmartCampus.',
      default      => 'Une erreur est survenue.'
    }; ?>
    <div class="sc-alert sc-alert--error" style="margin-top:var(--space-4)" data-auto-dismiss>
      <i class="fas fa-exclamation-circle sc-alert__icon"></i>
      <span><?= e($errMsg) ?></span>
    </div>
  <?php endif; ?>

</div>

<!-- Comptes de démo -->
<div style="margin-top:var(--space-5);padding:var(--space-4);background:rgba(11,43,79,.04);border:1px dashed var(--c-border);border-radius:var(--r-md)">
  <p style="font-size:.75rem;font-weight:700;color:var(--c-text-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:var(--space-3)">
    <i class="fas fa-flask me-1"></i> Comptes de démonstration
  </p>
  <div style="display:flex;flex-direction:column;gap:var(--space-2)">
    <?php foreach ([
      ['role' => 'Admin',      'email' => 'admin@iua.ac.ci',  'icon' => 'fa-shield-alt',        'color' => '#0b2b4f'],
      ['role' => 'Professeur', 'email' => 'prof@iua.ac.ci',   'icon' => 'fa-chalkboard-teacher', 'color' => '#1a4a7a'],
      ['role' => 'Étudiant',   'email' => 'etudiant@iua.ac.ci','icon' => 'fa-user-graduate',      'color' => '#e8960a'],
    ] as $demo): ?>
      <button type="button"
        onclick="fillDemo('<?= $demo['email'] ?>')"
        style="display:flex;align-items:center;gap:var(--space-2);padding:6px 10px;background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-sm);cursor:pointer;font-size:.78rem;transition:all .15s;text-align:left"
        onmouseover="this.style.borderColor='var(--c-navy)'" onmouseout="this.style.borderColor='var(--c-border)'">
        <i class="fas <?= $demo['icon'] ?>" style="color:<?= $demo['color'] ?>;width:16px"></i>
        <span style="color:var(--c-text-muted)"><?= $demo['role'] ?> :</span>
        <span style="color:var(--c-navy);font-weight:500"><?= $demo['email'] ?></span>
      </button>
    <?php endforeach; ?>
  </div>
</div>

<script>
// Toggle password visibility
document.getElementById('togglePassword')?.addEventListener('click', function () {
  const input = document.getElementById('password');
  const icon  = document.getElementById('eyeIcon');
  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fas fa-eye-slash';
  } else {
    input.type = 'password';
    icon.className = 'fas fa-eye';
  }
});

// Fill demo credentials
function fillDemo(email) {
  document.getElementById('email').value    = email;
  document.getElementById('password').value = 'SmartAdmin2025!';
  document.getElementById('email').focus();
}
</script>
