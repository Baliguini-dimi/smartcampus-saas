<?php
/**
 * @var array  $professors
 * @var array  $levels
 * @var array  $types
 */
$pageTitle = 'Nouveau cours';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('courses') ?>">Cours</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Nouveau</span>
    </div>
    <h1 class="sc-page-title">Nouveau <span>cours</span></h1>
  </div>
  <a href="<?= url('courses') ?>" class="sc-btn sc-btn--ghost">
    <i class="fas fa-arrow-left"></i> Retour
  </a>
</div>

<div style="max-width:800px">
  <form method="POST" action="<?= url('admin/courses') ?>" data-loading>
    <?= csrf_field() ?>

    <!-- Identification -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-id-card"></i> Identification</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:grid;grid-template-columns:1fr 2fr;gap:var(--space-5)">

          <div class="sc-form-group">
            <label class="sc-label">Code <span class="required">*</span></label>
            <input type="text" name="code" class="sc-input" required maxlength="50"
              placeholder="INF301"
              value="<?= e($_POST['code'] ?? '') ?>"
              style="text-transform:uppercase"
              oninput="this.value=this.value.toUpperCase()">
            <p class="sc-hint">Code unique du cours (ex: INF301, MAT201)</p>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Intitulé <span class="required">*</span></label>
            <input type="text" name="title" class="sc-input" required maxlength="255"
              placeholder="Algorithmique avancée et étude de complexité"
              value="<?= e($_POST['title'] ?? '') ?>">
          </div>

        </div>
      </div>
    </div>

    <!-- Organisation -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-sitemap"></i> Organisation</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--space-5)">

          <div class="sc-form-group">
            <label class="sc-label">Département</label>
            <input type="text" name="department" class="sc-input"
              placeholder="Génie Informatique"
              value="<?= e($_POST['department'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Niveau</label>
            <select name="level" class="sc-select">
              <?php foreach ($levels as $l): ?>
                <option value="<?= $l ?>" <?= (($_POST['level'] ?? 'M1') === $l) ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Type de cours</label>
            <select name="type" class="sc-select">
              <?php foreach ($types as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= (($_POST['type'] ?? 'CM') === $val) ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Crédits</label>
            <input type="number" name="credits" class="sc-input"
              min="0.5" max="10" step="0.5"
              value="<?= e($_POST['credits'] ?? 3) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Coefficient</label>
            <input type="number" name="coefficient" class="sc-input"
              min="0.5" max="5" step="0.5"
              value="<?= e($_POST['coefficient'] ?? 1) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Capacité max</label>
            <input type="number" name="capacity" class="sc-input"
              min="1" max="500"
              value="<?= e($_POST['capacity'] ?? 50) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Semestre</label>
            <select name="semester" class="sc-select">
              <?php for ($s = 1; $s <= 8; $s++): ?>
                <option value="<?= $s ?>" <?= (($_POST['semester'] ?? 1) == $s) ? 'selected' : '' ?>>Semestre <?= $s ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Année académique</label>
            <input type="text" name="academic_year" class="sc-input"
              placeholder="2024-2025"
              value="<?= e($_POST['academic_year'] ?? date('Y').'-'.(date('Y')+1)) ?>">
          </div>

        </div>
      </div>
    </div>

    <!-- Professeur -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-chalkboard-teacher"></i> Professeur responsable</h3>
      </div>
      <div class="sc-card__body">
        <div class="sc-form-group" style="margin-bottom:0">
          <label class="sc-label">Assigner un professeur</label>
          <select name="professor_id" class="sc-select">
            <option value="">— Non assigné —</option>
            <?php foreach ($professors as $p): ?>
              <option value="<?= $p['id'] ?>"
                <?= (($_POST['professor_id'] ?? '') == $p['id']) ? 'selected' : '' ?>>
                <?= e($p['first_name'] . ' ' . $p['last_name']) ?>
                <?= $p['specialization'] ? '(' . e($p['specialization']) . ')' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (empty($professors)): ?>
            <p class="sc-hint" style="color:var(--c-warning)">
              <i class="fas fa-exclamation-triangle"></i>
              Aucun professeur disponible. <a href="<?= url('admin/professors/create') ?>">Ajoutez un professeur d'abord.</a>
            </p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Contenu (optionnel) -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-file-alt"></i> Contenu (optionnel)</h3>
        <span style="font-size:.75rem;color:rgba(255,255,255,.7)">Peut être généré avec l'IA après création</span>
      </div>
      <div class="sc-card__body">

        <div class="sc-form-group">
          <label class="sc-label">Description</label>
          <textarea name="description" class="sc-textarea" rows="3"
            placeholder="Brève description du cours..."><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="sc-form-group">
          <label class="sc-label">Objectifs <span style="font-size:.75rem;color:var(--c-text-muted)">(un par ligne)</span></label>
          <textarea name="objectives" class="sc-textarea" rows="4"
            placeholder="Comprendre les structures de données avancées&#10;Maîtriser l'analyse de complexité..."><?= e($_POST['objectives'] ?? '') ?></textarea>
        </div>

        <div class="sc-form-group" style="margin-bottom:0">
          <label class="sc-label">Plan du cours <span style="font-size:.75rem;color:var(--c-text-muted)">(un point par ligne)</span></label>
          <textarea name="syllabus" class="sc-textarea" rows="5"
            placeholder="Introduction et rappels&#10;Structures de données avancées&#10;Algorithmes de tri..."><?= e($_POST['syllabus'] ?? '') ?></textarea>
        </div>

      </div>
    </div>

    <!-- Actions -->
    <div style="display:flex;gap:var(--space-3);justify-content:flex-end">
      <a href="<?= url('courses') ?>" class="sc-btn sc-btn--ghost">Annuler</a>
      <button type="submit" class="sc-btn sc-btn--primary" data-loading-text="Création en cours...">
        <i class="fas fa-plus"></i> Créer le cours
      </button>
    </div>

  </form>
</div>
