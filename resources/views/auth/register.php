<?php /** @var array $tenants */ ?>

<div class="auth-form-card">

  <div style="margin-bottom:var(--space-6)">
    <h1 class="sc-auth-box__title">Créer un compte 🎓</h1>
    <p class="sc-auth-box__subtitle">Rejoignez votre établissement sur SmartCampus</p>
  </div>

  <form action="<?= url('auth/register') ?>" method="POST" data-loading>
    <?= csrf_field() ?>

    <!-- Prénom + Nom -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
      <div class="sc-form-group" style="margin-bottom:0">
        <label class="sc-label" for="first_name">Prénom <span class="required">*</span></label>
        <input type="text" id="first_name" name="first_name" class="sc-input"
          placeholder="Dimitri" required maxlength="100"
          value="<?= e($_POST['first_name'] ?? '') ?>">
      </div>
      <div class="sc-form-group" style="margin-bottom:0">
        <label class="sc-label" for="last_name">Nom <span class="required">*</span></label>
        <input type="text" id="last_name" name="last_name" class="sc-input"
          placeholder="BALIGUINI" required maxlength="100"
          value="<?= e($_POST['last_name'] ?? '') ?>">
      </div>
    </div>

    <div class="sc-form-group" style="margin-top:var(--space-4)">
      <label class="sc-label" for="email">Email <span class="required">*</span></label>
      <div class="sc-input-group">
        <i class="fas fa-envelope sc-input-group__icon"></i>
        <input type="email" id="email" name="email" class="sc-input"
          placeholder="vous@email.com" required autocomplete="email"
          value="<?= e($_POST['email'] ?? '') ?>">
      </div>
    </div>

    <!-- Établissement -->
    <div class="sc-form-group">
      <label class="sc-label" for="tenant_id">Établissement <span class="required">*</span></label>
      <div class="sc-input-group">
        <i class="fas fa-university sc-input-group__icon"></i>
        <select id="tenant_id" name="tenant_id" class="sc-select" style="padding-left:42px" required>
          <option value="">Sélectionnez votre établissement...</option>
          <?php foreach ($tenants as $t): ?>
            <option value="<?= $t['id'] ?>"
              <?= (isset($_POST['tenant_id']) && $_POST['tenant_id'] == $t['id']) ? 'selected' : '' ?>>
              <?= e($t['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Rôle -->
    <div class="sc-form-group">
      <label class="sc-label">Je suis <span class="required">*</span></label>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3)">
        <?php foreach ([
          ['value' => 'student',   'label' => 'Étudiant(e)',  'icon' => 'fa-user-graduate'],
          ['value' => 'professor', 'label' => 'Professeur',   'icon' => 'fa-chalkboard-teacher'],
        ] as $r): ?>
          <label for="role_<?= $r['value'] ?>"
            style="display:flex;align-items:center;gap:var(--space-3);padding:12px var(--space-4);border:2px solid var(--c-border);border-radius:var(--r-md);cursor:pointer;transition:all .15s"
            id="label_<?= $r['value'] ?>">
            <input type="radio" id="role_<?= $r['value'] ?>" name="role" value="<?= $r['value'] ?>"
              <?= (($_POST['role'] ?? 'student') === $r['value']) ? 'checked' : '' ?>
              style="accent-color:var(--c-navy)"
              onchange="updateRoleStyle()">
            <i class="fas <?= $r['icon'] ?>" style="color:var(--c-navy-light)"></i>
            <span style="font-size:.875rem;font-weight:500"><?= $r['label'] ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Mot de passe -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-4)">
      <div class="sc-form-group" style="margin-bottom:0">
        <label class="sc-label" for="password">Mot de passe <span class="required">*</span></label>
        <div class="sc-input-group" style="position:relative">
          <i class="fas fa-lock sc-input-group__icon"></i>
          <input type="password" id="password" name="password" class="sc-input"
            placeholder="Min. 8 caractères" required minlength="8"
            style="padding-right:44px" oninput="checkPasswordStrength(this.value)">
          <button type="button" onclick="togglePwd('password','eye1')"
            style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--c-text-muted);cursor:pointer">
            <i class="fas fa-eye" id="eye1"></i>
          </button>
        </div>
        <!-- Indicateur force -->
        <div style="display:flex;gap:3px;margin-top:6px" id="strengthBars">
          <div class="sc-skeleton" style="flex:1;height:3px;border-radius:2px" id="bar1"></div>
          <div class="sc-skeleton" style="flex:1;height:3px;border-radius:2px" id="bar2"></div>
          <div class="sc-skeleton" style="flex:1;height:3px;border-radius:2px" id="bar3"></div>
          <div class="sc-skeleton" style="flex:1;height:3px;border-radius:2px" id="bar4"></div>
        </div>
      </div>
      <div class="sc-form-group" style="margin-bottom:0">
        <label class="sc-label" for="password_confirmation">Confirmer <span class="required">*</span></label>
        <div class="sc-input-group" style="position:relative">
          <i class="fas fa-lock sc-input-group__icon"></i>
          <input type="password" id="password_confirmation" name="password_confirmation"
            class="sc-input" placeholder="Répétez" required minlength="8"
            style="padding-right:44px">
          <button type="button" onclick="togglePwd('password_confirmation','eye2')"
            style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--c-text-muted);cursor:pointer">
            <i class="fas fa-eye" id="eye2"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- CGU -->
    <div style="display:flex;align-items:flex-start;gap:var(--space-2);margin:var(--space-5) 0">
      <input type="checkbox" id="terms" required
        style="width:16px;height:16px;margin-top:2px;accent-color:var(--c-navy);cursor:pointer">
      <label for="terms" style="font-size:.8rem;color:var(--c-text-muted);cursor:pointer;line-height:1.5">
        J'accepte les <a href="#" style="color:var(--c-navy);font-weight:600">conditions d'utilisation</a>
        et la <a href="#" style="color:var(--c-navy);font-weight:600">politique de confidentialité</a>
      </label>
    </div>

    <button type="submit" class="sc-btn sc-btn--primary sc-btn--full sc-btn--lg"
      data-loading-text="Création en cours...">
      <i class="fas fa-user-plus"></i>
      Créer mon compte
    </button>
  </form>

  <div class="auth-divider"></div>

  <div style="text-align:center;font-size:.875rem;color:var(--c-text-muted)">
    Déjà inscrit ?
    <a href="<?= url('auth/login') ?>" style="color:var(--c-navy);font-weight:600">Se connecter</a>
  </div>

</div>

<script>
function togglePwd(id, iconId) {
  const input = document.getElementById(id);
  const icon  = document.getElementById(iconId);
  input.type  = input.type === 'password' ? 'text' : 'password';
  icon.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}

function checkPasswordStrength(value) {
  const bars   = ['bar1','bar2','bar3','bar4'];
  const colors = ['var(--c-danger)','var(--c-warning)','var(--c-info)','var(--c-success)'];
  let score = 0;
  if (value.length >= 8)              score++;
  if (/[A-Z]/.test(value))            score++;
  if (/[0-9]/.test(value))            score++;
  if (/[^A-Za-z0-9]/.test(value))     score++;

  bars.forEach((id, i) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.background = i < score ? colors[score - 1] : 'var(--c-border)';
    el.style.animation  = 'none';
  });
}

function updateRoleStyle() {
  document.querySelectorAll('[id^="label_"]').forEach(el => {
    el.style.borderColor = 'var(--c-border)';
    el.style.background  = 'transparent';
  });
  const checked = document.querySelector('input[name="role"]:checked');
  if (checked) {
    const label = document.getElementById('label_' + checked.value);
    if (label) {
      label.style.borderColor = 'var(--c-navy)';
      label.style.background  = 'rgba(11,43,79,.04)';
    }
  }
}
updateRoleStyle();
</script>
