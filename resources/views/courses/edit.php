<?php
/**
 * @var array $course
 * @var array $professors
 * @var array $levels
 * @var array $types
 */
$pageTitle = 'Modifier ' . $course['code'];
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('courses') ?>">Cours</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url("courses/{$course['id']}") ?>"><?= e($course['code']) ?></a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Modifier</span>
    </div>
    <h1 class="sc-page-title">Modifier <span><?= e($course['code']) ?></span></h1>
  </div>
  <a href="<?= url("courses/{$course['id']}") ?>" class="sc-btn sc-btn--ghost">
    <i class="fas fa-arrow-left"></i> Retour
  </a>
</div>

<div style="max-width:800px">
  <form method="POST" action="<?= url("admin/courses/{$course['id']}") ?>" data-loading>
    <?= csrf_field() ?>

    <!-- Identification (code non modifiable) -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-id-card"></i> Identification</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:grid;grid-template-columns:1fr 2fr;gap:var(--space-5)">
          <div class="sc-form-group">
            <label class="sc-label">Code</label>
            <input type="text" class="sc-input" value="<?= e($course['code']) ?>" disabled
              style="opacity:.6;cursor:not-allowed">
            <p class="sc-hint">Le code ne peut pas être modifié.</p>
          </div>
          <div class="sc-form-group">
            <label class="sc-label">Intitulé <span class="required">*</span></label>
            <input type="text" name="title" class="sc-input" required
              value="<?= e($course['title']) ?>">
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
              value="<?= e($course['department'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Niveau</label>
            <select name="level" class="sc-select">
              <?php foreach ($levels as $l): ?>
                <option value="<?= $l ?>" <?= ($course['level'] ?? '') === $l ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Type</label>
            <select name="type" class="sc-select">
              <?php foreach ($types as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= ($course['type'] ?? 'CM') === $val ? 'selected' : '' ?>><?= $lbl ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Crédits</label>
            <input type="number" name="credits" class="sc-input" min="0.5" max="10" step="0.5"
              value="<?= e($course['credits'] ?? 3) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Coefficient</label>
            <input type="number" name="coefficient" class="sc-input" min="0.5" max="5" step="0.5"
              value="<?= e($course['coefficient'] ?? 1) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Capacité</label>
            <input type="number" name="capacity" class="sc-input" min="1" max="500"
              value="<?= e($course['capacity'] ?? 50) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Semestre</label>
            <select name="semester" class="sc-select">
              <?php for ($s = 1; $s <= 8; $s++): ?>
                <option value="<?= $s ?>" <?= ($course['semester'] ?? 1) == $s ? 'selected' : '' ?>>Semestre <?= $s ?></option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Année académique</label>
            <input type="text" name="academic_year" class="sc-input"
              value="<?= e($course['academic_year'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Statut</label>
            <select name="status" class="sc-select">
              <option value="active"   <?= ($course['status']??'active') === 'active'   ? 'selected':'' ?>>Actif</option>
              <option value="inactive" <?= ($course['status']??'') === 'inactive' ? 'selected':'' ?>>Inactif</option>
              <option value="archived" <?= ($course['status']??'') === 'archived' ? 'selected':'' ?>>Archivé</option>
            </select>
          </div>

        </div>
      </div>
    </div>

    <!-- Professeur -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-chalkboard-teacher"></i> Professeur</h3>
      </div>
      <div class="sc-card__body">
        <select name="professor_id" class="sc-select">
          <option value="">— Non assigné —</option>
          <?php foreach ($professors as $p): ?>
            <option value="<?= $p['id'] ?>"
              <?= ($course['prof_id'] ?? '') == $p['id'] ? 'selected' : '' ?>>
              <?= e($p['first_name'] . ' ' . $p['last_name']) ?>
              <?= $p['specialization'] ? '(' . e($p['specialization']) . ')' : '' ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Contenu -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-file-alt"></i> Contenu pédagogique</h3>
        <button type="button" class="sc-btn sc-btn--sm"
          style="background:rgba(255,255,255,.15);color:#fff;border:none"
          onclick="generateContentInline()">
          <i class="fas fa-robot"></i> Générer avec l'IA
        </button>
      </div>
      <div class="sc-card__body">

        <div class="sc-form-group">
          <label class="sc-label">Description</label>
          <textarea name="description" id="descField" class="sc-textarea" rows="4"><?= e($course['description'] ?? '') ?></textarea>
        </div>

        <div class="sc-form-group">
          <label class="sc-label">Objectifs <span style="font-size:.75rem;color:var(--c-text-muted)">(un par ligne)</span></label>
          <textarea name="objectives" id="objField" class="sc-textarea" rows="5"><?= e($course['objectives'] ?? '') ?></textarea>
        </div>

        <div class="sc-form-group" style="margin-bottom:0">
          <label class="sc-label">Plan du cours <span style="font-size:.75rem;color:var(--c-text-muted)">(un point par ligne)</span></label>
          <textarea name="syllabus" id="sylField" class="sc-textarea" rows="6"><?= e($course['syllabus'] ?? '') ?></textarea>
        </div>

      </div>
    </div>

    <!-- Actions -->
    <div style="display:flex;gap:var(--space-3);justify-content:flex-end">
      <a href="<?= url("courses/{$course['id']}") ?>" class="sc-btn sc-btn--ghost">Annuler</a>
      <button type="submit" class="sc-btn sc-btn--primary" data-loading-text="Sauvegarde...">
        <i class="fas fa-save"></i> Enregistrer
      </button>
    </div>

  </form>
</div>

<script>
async function generateContentInline() {
  const confirmed = await SC.confirm(
    'L\'IA va générer automatiquement la description, les objectifs et le plan pour ce cours. Le contenu existant sera remplacé.',
    'Générer le contenu IA ?'
  );
  if (!confirmed) return;

  SC.toast('Génération en cours... ⏳', 'info', 8000);

  const res = await SC.post('<?= url("courses/{$course['id']}/generate-content") ?>');
  if (res.ok && res.data.success) {
    const d = res.data.data;
    if (d?.description) document.getElementById('descField').value = d.description;
    if (d?.objectives)  document.getElementById('objField').value  = Array.isArray(d.objectives) ? d.objectives.join('\n') : d.objectives;
    if (d?.syllabus)    document.getElementById('sylField').value  = Array.isArray(d.syllabus) ? d.syllabus.join('\n') : d.syllabus;
    SC.toast('Contenu généré ! Vérifiez avant de sauvegarder.', 'success');
  } else {
    SC.toast(res.data?.message || 'Erreur IA. Réessayez.', 'error');
  }
}
</script>
