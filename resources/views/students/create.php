<?php
/**
 * Vue create étudiant
 * @var array $levels
 */
$pageTitle = 'Ajouter un étudiant';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('students') ?>">Étudiants</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Ajouter</span>
    </div>
    <h1 class="sc-page-title">Ajouter un <span>étudiant</span></h1>
  </div>
  <a href="<?= url('students') ?>" class="sc-btn sc-btn--ghost">
    <i class="fas fa-arrow-left"></i> Retour
  </a>
</div>

<div style="max-width:760px">
  <form method="POST" action="<?= url('admin/students') ?>" data-loading>
    <?= csrf_field() ?>

    <!-- Section : Infos personnelles -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-user"></i> Informations personnelles</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-5)">

          <div class="sc-form-group">
            <label class="sc-label">Prénom <span class="required">*</span></label>
            <input type="text" name="first_name" class="sc-input"
              placeholder="Dimitri" required maxlength="100"
              value="<?= e($_POST['first_name'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Nom <span class="required">*</span></label>
            <input type="text" name="last_name" class="sc-input"
              placeholder="BALIGUINI" required maxlength="100"
              value="<?= e($_POST['last_name'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Email <span class="required">*</span></label>
            <div class="sc-input-group">
              <i class="fas fa-envelope sc-input-group__icon"></i>
              <input type="email" name="email" class="sc-input"
                placeholder="etudiant@email.com" required
                value="<?= e($_POST['email'] ?? '') ?>">
            </div>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Téléphone</label>
            <div class="sc-input-group">
              <i class="fas fa-phone sc-input-group__icon"></i>
              <input type="tel" name="phone" class="sc-input"
                placeholder="+225 07 00 00 00 00"
                value="<?= e($_POST['phone'] ?? '') ?>">
            </div>
          </div>

          <div class="sc-form-group" style="grid-column:span 2">
            <label class="sc-label">Mot de passe initial</label>
            <div class="sc-input-group">
              <i class="fas fa-lock sc-input-group__icon"></i>
              <input type="text" name="password" class="sc-input"
                placeholder="Laissez vide pour le mot de passe par défaut"
                value="<?= e($_POST['password'] ?? '') ?>">
            </div>
            <p class="sc-hint">Par défaut : <code>SmartCampus2025!</code> — L'étudiant pourra le changer depuis son profil.</p>
          </div>

        </div>
      </div>
    </div>

    <!-- Section : Infos académiques -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-graduation-cap"></i> Informations académiques</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-5)">

          <div class="sc-form-group">
            <label class="sc-label">Matricule</label>
            <input type="text" name="matricule" class="sc-input"
              placeholder="Auto-généré si vide"
              value="<?= e($_POST['matricule'] ?? '') ?>">
            <p class="sc-hint">Laissez vide pour une génération automatique.</p>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Niveau</label>
            <select name="level" class="sc-select">
              <?php foreach ($levels as $l): ?>
                <option value="<?= $l ?>" <?= (($_POST['level'] ?? 'M1') === $l) ? 'selected' : '' ?>>
                  <?= $l ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Département</label>
            <input type="text" name="department" class="sc-input"
              placeholder="Génie Informatique"
              value="<?= e($_POST['department'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Filière</label>
            <input type="text" name="field_of_study" class="sc-input"
              placeholder="Big Data & IA"
              value="<?= e($_POST['field_of_study'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Année académique</label>
            <input type="text" name="academic_year" class="sc-input"
              placeholder="2024-2025"
              value="<?= e($_POST['academic_year'] ?? date('Y') . '-' . (date('Y') + 1)) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Date d'inscription</label>
            <input type="date" name="enrollment_date" class="sc-input"
              value="<?= e($_POST['enrollment_date'] ?? date('Y-m-d')) ?>">
          </div>

        </div>
      </div>
    </div>

    <!-- Actions -->
    <div style="display:flex;gap:var(--space-3);justify-content:flex-end">
      <a href="<?= url('students') ?>" class="sc-btn sc-btn--ghost">Annuler</a>
      <button type="submit" class="sc-btn sc-btn--primary" data-loading-text="Création en cours...">
        <i class="fas fa-user-plus"></i> Créer l'étudiant
      </button>
    </div>

  </form>
</div>
