<?php
/**
 * @var array $student
 * @var array $levels
 */
$pageTitle = 'Modifier ' . $student['first_name'];
$initials  = strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1));
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('students') ?>">Étudiants</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url("students/{$student['id']}") ?>"><?= e($student['first_name'] . ' ' . $student['last_name']) ?></a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Modifier</span>
    </div>
    <h1 class="sc-page-title">Modifier <span><?= e($student['first_name']) ?></span></h1>
  </div>
  <a href="<?= url("students/{$student['id']}") ?>" class="sc-btn sc-btn--ghost">
    <i class="fas fa-arrow-left"></i> Retour au profil
  </a>
</div>

<div style="max-width:760px">
  <form method="POST" action="<?= url("admin/students/{$student['id']}") ?>"
    enctype="multipart/form-data" data-loading>
    <?= csrf_field() ?>

    <!-- Avatar -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-camera"></i> Photo de profil</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:flex;align-items:center;gap:var(--space-6)">
          <!-- Prévisualisation -->
          <?php if (!empty($student['avatar'])): ?>
            <img id="avatarPreview" src="<?= e($student['avatar']) ?>"
              style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--c-border)">
          <?php else: ?>
            <div id="avatarPreview"
              style="width:80px;height:80px;border-radius:50%;background:var(--grad-navy);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-size:1.5rem;font-weight:800;color:#fff">
              <?= $initials ?>
            </div>
          <?php endif; ?>

          <div>
            <input type="file" name="avatar" id="avatarInput" accept="image/*" style="display:none"
              data-preview="avatarPreview"
              onchange="previewAvatar(this)">
            <button type="button" onclick="document.getElementById('avatarInput').click()"
              class="sc-btn sc-btn--outline sc-btn--sm">
              <i class="fas fa-upload"></i> Changer la photo
            </button>
            <p class="sc-hint" style="margin-top:var(--space-2)">JPG, PNG ou WebP · Max 5 MB</p>
          </div>
        </div>
      </div>
    </div>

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
              value="<?= e($student['first_name']) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Nom <span class="required">*</span></label>
            <input type="text" name="last_name" class="sc-input" required
              value="<?= e($student['last_name']) ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Email</label>
            <div class="sc-input-group">
              <i class="fas fa-envelope sc-input-group__icon"></i>
              <input type="email" name="email" class="sc-input"
                value="<?= e($student['email']) ?>">
            </div>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Téléphone</label>
            <div class="sc-input-group">
              <i class="fas fa-phone sc-input-group__icon"></i>
              <input type="tel" name="phone" class="sc-input"
                value="<?= e($student['phone'] ?? '') ?>">
            </div>
          </div>

        </div>
      </div>
    </div>

    <!-- Infos académiques -->
    <div class="sc-card" style="margin-bottom:var(--space-6)">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-graduation-cap"></i> Informations académiques</h3>
      </div>
      <div class="sc-card__body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-5)">

          <div class="sc-form-group">
            <label class="sc-label">Matricule</label>
            <input type="text" class="sc-input" value="<?= e($student['matricule']) ?>" disabled
              style="opacity:.6;cursor:not-allowed">
            <p class="sc-hint">Le matricule ne peut pas être modifié.</p>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Niveau</label>
            <select name="level" class="sc-select">
              <?php foreach ($levels as $l): ?>
                <option value="<?= $l ?>" <?= ($student['level'] ?? '') === $l ? 'selected' : '' ?>>
                  <?= $l ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Département</label>
            <input type="text" name="department" class="sc-input"
              value="<?= e($student['department'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Filière</label>
            <input type="text" name="field_of_study" class="sc-input"
              value="<?= e($student['field_of_study'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Année académique</label>
            <input type="text" name="academic_year" class="sc-input"
              value="<?= e($student['academic_year'] ?? '') ?>">
          </div>

          <div class="sc-form-group">
            <label class="sc-label">Statut</label>
            <select name="status" class="sc-select">
              <?php foreach ([
                'active'    => 'Actif',
                'suspended' => 'Suspendu',
                'graduated' => 'Diplômé',
                'dropped'   => 'Abandonné',
                'on_leave'  => 'En congé',
              ] as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= ($student['status'] ?? 'active') === $val ? 'selected' : '' ?>>
                  <?= $lbl ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

        </div>
      </div>
    </div>

    <!-- Actions -->
    <div style="display:flex;gap:var(--space-3);justify-content:flex-end">
      <a href="<?= url("students/{$student['id']}") ?>" class="sc-btn sc-btn--ghost">Annuler</a>
      <button type="submit" class="sc-btn sc-btn--primary" data-loading-text="Sauvegarde...">
        <i class="fas fa-save"></i> Enregistrer les modifications
      </button>
    </div>

  </form>
</div>

<script>
function previewAvatar(input) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = (e) => {
    const preview = document.getElementById('avatarPreview');
    if (preview.tagName === 'IMG') {
      preview.src = e.target.result;
    } else {
      // Remplacer le div par une image
      const img = document.createElement('img');
      img.id    = 'avatarPreview';
      img.src   = e.target.result;
      img.style.cssText = 'width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--c-border)';
      preview.replaceWith(img);
    }
  };
  reader.readAsDataURL(input.files[0]);
}
</script>
