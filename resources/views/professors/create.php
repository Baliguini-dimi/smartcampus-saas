<?php $pageTitle = 'Ajouter un professeur'; ?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('professors') ?>">Professeurs</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Ajouter</span>
    </div>
    <h1 class="sc-page-title">Ajouter un <span>professeur</span></h1>
  </div>
  <a href="<?= url('professors') ?>" class="sc-btn sc-btn--ghost">
    <i class="fas fa-arrow-left"></i> Retour
  </a>
</div>

<div style="max-width:760px">
  <form method="POST" action="<?= url('admin/professors') ?>" data-loading>
    <?= csrf_field() ?>

    <!-- Infos personnelles -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-user"></i> Informations personnelles</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-5)">

          <div class="sc-form-group">
            <label class="sc-label">Prénom <span class="required">*</span></label>
            <input type="text" name="first_name" class="sc-input" required
              value="<?= e($_POST['first_name'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Nom <span class="required">*</span></label>
            <input type="text" name="last_name" class="sc-input" required
              value="<?= e($_POST['last_name'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Email <span class="required">*</span></label>
            <div class="sc-input-group">
              <i class="fas fa-envelope sc-input-group__icon"></i>
              <input type="email" name="email" class="sc-input" required
                value="<?= e($_POST['email'] ?? '') ?>">
            </div>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Téléphone</label>
            <div class="sc-input-group">
              <i class="fas fa-phone sc-input-group__icon"></i>
              <input type="tel" name="phone" class="sc-input"
                value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
          </div>

          <div class="sc-form-group" style="grid-column:span 2">
            <label class="sc-label">Mot de passe initial</label>
            <div class="sc-input-group">
              <i class="fas fa-lock sc-input-group__icon"></i>
              <input type="text" name="password" class="sc-input"
                placeholder="Par défaut : SmartCampus2025!"
                value="<?= e($_POST['password'] ?? '') ?>">
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Infos professionnelles -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-chalkboard-teacher"></i> Informations professionnelles</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-5)">

          <div class="sc-form-group">
            <label class="sc-label">Matricule employé</label>
            <input type="text" name="employee_id" class="sc-input"
              placeholder="Auto-généré si vide"
              value="<?= e($_POST['employee_id'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Qualification</label>
            <input type="text" name="qualification" class="sc-input"
              placeholder="PhD, Master, Doctorat..."
              value="<?= e($_POST['qualification'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Département</label>
            <input type="text" name="department" class="sc-input"
              placeholder="Génie Informatique"
              value="<?= e($_POST['department'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Spécialisation</label>
            <input type="text" name="specialization" class="sc-input"
              placeholder="Intelligence Artificielle, Réseaux..."
              value="<?= e($_POST['specialization'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Bureau / Salle</label>
            <input type="text" name="office_location" class="sc-input"
              placeholder="Bâtiment A, Salle 205"
              value="<?= e($_POST['office_location'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Date d'embauche</label>
            <input type="date" name="hire_date" class="sc-input"
              value="<?= e($_POST['hire_date'] ?? date('Y-m-d')) ?>">
          </div>

          <div class="sc-form-group" style="grid-column:span 2">
            <label class="sc-label">Horaires de permanence</label>
            <textarea name="office_hours" class="sc-textarea" rows="2"
              placeholder="Lundi 10h-12h, Mercredi 14h-16h..."><?= e($_POST['office_hours'] ?? '') ?></textarea>
          </div>

        </div>
      </div>
    </div>

    <div style="display:flex;gap:var(--space-3);justify-content:flex-end">
      <a href="<?= url('professors') ?>" class="sc-btn sc-btn--ghost">Annuler</a>
      <button type="submit" class="sc-btn sc-btn--primary" data-loading-text="Création...">
        <i class="fas fa-user-plus"></i> Créer le professeur
      </button>
    </div>
  </form>
</div>
