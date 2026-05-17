<?php /** @var string $token */ ?>

<div class="auth-form-card">

  <div style="margin-bottom:var(--space-8)">
    <div style="width:56px;height:56px;background:rgba(34,197,94,.1);border-radius:var(--r-lg);display:flex;align-items:center;justify-content:center;margin-bottom:var(--space-4)">
      <i class="fas fa-shield-alt" style="color:var(--c-success);font-size:1.4rem"></i>
    </div>
    <h1 class="sc-auth-box__title">Nouveau mot de passe</h1>
    <p class="sc-auth-box__subtitle">Choisissez un mot de passe fort et unique.</p>
  </div>

  <form action="<?= url("auth/reset/$token") ?>" method="POST" data-loading>
    <?= csrf_field() ?>

    <div class="sc-form-group">
      <label class="sc-label" for="password">Nouveau mot de passe <span class="required">*</span></label>
      <div class="sc-input-group" style="position:relative">
        <i class="fas fa-lock sc-input-group__icon"></i>
        <input type="password" id="password" name="password" class="sc-input"
          placeholder="Min. 8 caractères" required minlength="8" autofocus
          style="padding-right:44px" oninput="checkStrength(this.value)">
        <button type="button" onclick="togglePwd()"
          style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--c-text-muted);cursor:pointer">
          <i class="fas fa-eye" id="eyeIcon"></i>
        </button>
      </div>
      <!-- Barre de force -->
      <div style="display:flex;gap:3px;margin-top:6px">
        <div id="b1" style="flex:1;height:3px;border-radius:2px;background:var(--c-border);transition:.3s"></div>
        <div id="b2" style="flex:1;height:3px;border-radius:2px;background:var(--c-border);transition:.3s"></div>
        <div id="b3" style="flex:1;height:3px;border-radius:2px;background:var(--c-border);transition:.3s"></div>
        <div id="b4" style="flex:1;height:3px;border-radius:2px;background:var(--c-border);transition:.3s"></div>
      </div>
      <p class="sc-hint" id="strengthLabel" style="margin-top:4px"></p>
    </div>

    <div class="sc-form-group">
      <label class="sc-label" for="password_confirmation">Confirmer <span class="required">*</span></label>
      <div class="sc-input-group">
        <i class="fas fa-lock sc-input-group__icon"></i>
        <input type="password" id="password_confirmation" name="password_confirmation"
          class="sc-input" placeholder="Répétez votre mot de passe" required minlength="8">
      </div>
    </div>

    <button type="submit" class="sc-btn sc-btn--primary sc-btn--full sc-btn--lg"
      data-loading-text="Mise à jour...">
      <i class="fas fa-check"></i>
      Mettre à jour le mot de passe
    </button>
  </form>

</div>

<script>
function togglePwd() {
  const input = document.getElementById('password');
  const icon  = document.getElementById('eyeIcon');
  input.type  = input.type === 'password' ? 'text' : 'password';
  icon.className = input.type === 'password' ? 'fas fa-eye' : 'fas fa-eye-slash';
}

function checkStrength(v) {
  const bars   = ['b1','b2','b3','b4'];
  const labels = ['', 'Faible', 'Moyen', 'Bien', 'Fort'];
  const colors = ['', 'var(--c-danger)', 'var(--c-warning)', 'var(--c-info)', 'var(--c-success)'];
  let s = 0;
  if (v.length >= 8)           s++;
  if (/[A-Z]/.test(v))        s++;
  if (/[0-9]/.test(v))        s++;
  if (/[^A-Za-z0-9]/.test(v)) s++;
  bars.forEach((id, i) => {
    document.getElementById(id).style.background = i < s ? colors[s] : 'var(--c-border)';
  });
  document.getElementById('strengthLabel').textContent = s > 0 ? labels[s] : '';
  document.getElementById('strengthLabel').style.color = colors[s] || '';
}
</script>
