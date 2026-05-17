<?php /** Vue : forgot password */ ?>

<div class="auth-form-card">

  <div style="margin-bottom:var(--space-8)">
    <div style="width:56px;height:56px;background:rgba(245,158,11,.1);border-radius:var(--r-lg);display:flex;align-items:center;justify-content:center;margin-bottom:var(--space-4)">
      <i class="fas fa-key" style="color:var(--c-warning);font-size:1.4rem"></i>
    </div>
    <h1 class="sc-auth-box__title">Mot de passe oublié ?</h1>
    <p class="sc-auth-box__subtitle">
      Entrez votre email et nous vous enverrons un lien de réinitialisation.
    </p>
  </div>

  <form action="<?= url('auth/forgot') ?>" method="POST" data-loading>
    <?= csrf_field() ?>

    <div class="sc-form-group">
      <label class="sc-label" for="email">Adresse email <span class="required">*</span></label>
      <div class="sc-input-group">
        <i class="fas fa-envelope sc-input-group__icon"></i>
        <input type="email" id="email" name="email" class="sc-input"
          placeholder="vous@etablissement.ci" required autofocus
          value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <p class="sc-hint">
        <i class="fas fa-info-circle me-1"></i>
        Un lien valable 1 heure vous sera envoyé.
      </p>
    </div>

    <button type="submit" class="sc-btn sc-btn--primary sc-btn--full sc-btn--lg"
      data-loading-text="Envoi en cours...">
      <i class="fas fa-paper-plane"></i>
      Envoyer le lien
    </button>
  </form>

  <div style="text-align:center;margin-top:var(--space-5)">
    <a href="<?= url('auth/login') ?>"
      style="display:inline-flex;align-items:center;gap:var(--space-2);font-size:.875rem;color:var(--c-text-muted)">
      <i class="fas fa-arrow-left"></i> Retour à la connexion
    </a>
  </div>

</div>
