<?php
/**
 * @var array  $students
 * @var array  $pagination
 * @var array  $filters
 * @var string $search
 * @var string $dept
 * @var string $status
 * @var string $level
 */
$pageTitle = 'Étudiants';
$canEdit   = has_any_role(['admin']);
?>

<!-- En-tête -->
<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Étudiants</span>
    </div>
    <h1 class="sc-page-title">
      <span>Étudiants</span>
      <span style="font-size:1rem;font-weight:500;color:var(--c-text-muted);margin-left:var(--space-3)">
        <?= number_format($pagination['total']) ?> au total
      </span>
    </h1>
  </div>

  <?php if ($canEdit): ?>
  <div style="display:flex;gap:var(--space-3);flex-wrap:wrap">
    <!-- Import CSV -->
    <button class="sc-btn sc-btn--ghost" data-modal="importModal">
      <i class="fas fa-file-upload"></i> Importer CSV
    </button>
    <!-- Export -->
    <a href="<?= url('admin/students/export') ?>" class="sc-btn sc-btn--ghost">
      <i class="fas fa-download"></i> Exporter
    </a>
    <!-- Ajouter -->
    <a href="<?= url('admin/students/create') ?>" class="sc-btn sc-btn--primary">
      <i class="fas fa-user-plus"></i> Ajouter un étudiant
    </a>
  </div>
  <?php endif; ?>
</div>

<!-- Barre de recherche + filtres -->
<div class="sc-card" style="margin-bottom:var(--space-6)">
  <div class="sc-card__body">
    <form method="GET" action="<?= url('students') ?>" id="filterForm">
      <div style="display:grid;grid-template-columns:1fr auto auto auto auto;gap:var(--space-4);align-items:end">

        <!-- Recherche -->
        <div>
          <label class="sc-label">Rechercher</label>
          <div class="sc-input-group">
            <i class="fas fa-search sc-input-group__icon"></i>
            <input type="text" name="search" class="sc-input"
              placeholder="Nom, matricule, email..."
              value="<?= e($search) ?>"
              oninput="debounceSubmit()">
          </div>
        </div>

        <!-- Département -->
        <div>
          <label class="sc-label">Département</label>
          <select name="dept" class="sc-select" onchange="this.form.submit()">
            <option value="">Tous</option>
            <?php foreach ($filters['departments'] as $d): ?>
              <option value="<?= e($d['department']) ?>" <?= $dept === $d['department'] ? 'selected' : '' ?>>
                <?= e($d['department']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Niveau -->
        <div>
          <label class="sc-label">Niveau</label>
          <select name="level" class="sc-select" onchange="this.form.submit()">
            <option value="">Tous</option>
            <?php foreach ($filters['levels'] as $l): ?>
              <option value="<?= e($l['level']) ?>" <?= $level === $l['level'] ? 'selected' : '' ?>>
                <?= e($l['level']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Statut -->
        <div>
          <label class="sc-label">Statut</label>
          <select name="status" class="sc-select" onchange="this.form.submit()">
            <option value="">Tous</option>
            <?php foreach (['active'=>'Actif','suspended'=>'Suspendu','graduated'=>'Diplômé','dropped'=>'Abandonné'] as $val => $lbl): ?>
              <option value="<?= $val ?>" <?= $status === $val ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Reset -->
        <?php if ($search || $dept || $level || $status): ?>
        <div>
          <label class="sc-label" style="opacity:0">.</label>
          <a href="<?= url('students') ?>" class="sc-btn sc-btn--ghost sc-btn--full">
            <i class="fas fa-times"></i> Réinitialiser
          </a>
        </div>
        <?php endif; ?>

      </div>
    </form>
  </div>
</div>

<!-- Table ou grille selon préférence -->
<?php if (empty($students)): ?>
  <!-- Empty state -->
  <div style="text-align:center;padding:4rem 2rem;background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg)">
    <div style="font-size:3rem;margin-bottom:1rem;opacity:.3">🎓</div>
    <h3 style="font-family:var(--font-display);color:var(--c-navy);margin-bottom:.5rem">
      <?= $search ? 'Aucun résultat' : 'Aucun étudiant' ?>
    </h3>
    <p style="color:var(--c-text-muted);font-size:.9rem;margin-bottom:1.5rem">
      <?= $search
        ? "Aucun étudiant ne correspond à « " . e($search) . " »"
        : "Commencez par ajouter des étudiants à votre établissement." ?>
    </p>
    <?php if ($canEdit && !$search): ?>
      <a href="<?= url('admin/students/create') ?>" class="sc-btn sc-btn--primary">
        <i class="fas fa-user-plus"></i> Ajouter le premier étudiant
      </a>
    <?php endif; ?>
  </div>

<?php else: ?>

  <!-- Vue Grille (cards) -->
  <div id="viewGrid">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:var(--space-5);margin-bottom:var(--space-6)">
      <?php foreach ($students as $s):
        $avg     = $s['avg_grade'] ? round($s['avg_grade'], 1) : null;
        $initials = strtoupper(substr($s['first_name'], 0, 1) . substr($s['last_name'], 0, 1));
        $statusColors = ['active'=>'#22c55e','suspended'=>'#f59e0b','graduated'=>'#3b82f6','dropped'=>'#ef4444'];
        $sc = $statusColors[$s['status']] ?? '#94a3b8';
      ?>
      <div class="sc-card" style="cursor:pointer;transition:all .2s"
        onclick="window.location='<?= url("students/{$s['id']}") ?>'"
        onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='var(--shadow-md)'"
        onmouseout="this.style.transform='';this.style.boxShadow=''">

        <!-- Header card -->
        <div style="padding:var(--space-5);border-bottom:1px solid var(--c-border-light)">
          <div style="display:flex;align-items:center;gap:var(--space-4)">
            <!-- Avatar -->
            <?php if (!empty($s['avatar'])): ?>
              <img src="<?= e($s['avatar']) ?>" class="sc-avatar sc-avatar--lg"
                style="border:3px solid <?= $sc ?>20">
            <?php else: ?>
              <div class="sc-avatar-placeholder sc-avatar-placeholder--lg"
                style="background:linear-gradient(135deg,<?= $sc ?>,<?= $sc ?>88)">
                <?= $initials ?>
              </div>
            <?php endif; ?>

            <div style="flex:1;min-width:0">
              <div style="font-family:var(--font-display);font-weight:700;color:var(--c-navy);
                white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                <?= e($s['first_name'] . ' ' . $s['last_name']) ?>
              </div>
              <div style="font-size:.78rem;color:var(--c-text-muted);margin-top:2px">
                <?= e($s['matricule']) ?>
              </div>
              <div style="margin-top:4px">
                <span class="sc-badge" style="background:<?= $sc ?>18;color:<?= $sc ?>;font-size:.68rem">
                  <?= ucfirst($s['status']) ?>
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Body card -->
        <div style="padding:var(--space-4) var(--space-5)">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3)">

            <div>
              <div style="font-size:.7rem;color:var(--c-text-light);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px">Niveau</div>
              <div style="font-size:.85rem;font-weight:600;color:var(--c-text)">
                <?= e($s['level'] ?? '—') ?>
              </div>
            </div>

            <div>
              <div style="font-size:.7rem;color:var(--c-text-light);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px">Cours</div>
              <div style="font-size:.85rem;font-weight:600;color:var(--c-text)">
                <?= $s['course_count'] ?? 0 ?> inscrit(s)
              </div>
            </div>

            <div>
              <div style="font-size:.7rem;color:var(--c-text-light);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px">Département</div>
              <div style="font-size:.82rem;color:var(--c-text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                <?= e($s['department'] ?? '—') ?>
              </div>
            </div>

            <div>
              <div style="font-size:.7rem;color:var(--c-text-light);text-transform:uppercase;letter-spacing:.05em;margin-bottom:2px">Moyenne</div>
              <?php if ($avg !== null): ?>
                <div style="font-size:.9rem;font-weight:700;color:<?= $avg >= 10 ? 'var(--c-success)' : 'var(--c-danger)' ?>">
                  <?= $avg ?>/20
                </div>
              <?php else: ?>
                <div style="font-size:.82rem;color:var(--c-text-muted)">—</div>
              <?php endif; ?>
            </div>

          </div>
        </div>

        <!-- Footer card (actions) -->
        <?php if ($canEdit): ?>
        <div style="padding:var(--space-3) var(--space-5);border-top:1px solid var(--c-border-light);display:flex;gap:var(--space-2);justify-content:flex-end"
          onclick="event.stopPropagation()">
          <a href="<?= url("students/{$s['id']}") ?>" class="sc-btn sc-btn--ghost sc-btn--sm"
            title="Voir le profil">
            <i class="fas fa-eye"></i>
          </a>
          <a href="<?= url("admin/students/{$s['id']}/edit") ?>" class="sc-btn sc-btn--ghost sc-btn--sm"
            title="Modifier">
            <i class="fas fa-pen"></i>
          </a>
          <button class="sc-btn sc-btn--danger sc-btn--sm"
            data-confirm="Supprimer l'étudiant <?= e($s['first_name'] . ' ' . $s['last_name']) ?> ?"
            data-form="delete-<?= $s['id'] ?>"
            title="Supprimer">
            <i class="fas fa-trash"></i>
          </button>
          <form id="delete-<?= $s['id'] ?>" method="POST" action="<?= url("admin/students/{$s['id']}") ?>" style="display:none">
            <?= csrf_field() ?>
            <?= method_field('DELETE') ?>
          </form>
        </div>
        <?php endif; ?>

      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Pagination -->
  <?php if ($pagination['total_pages'] > 1): ?>
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:var(--space-4);padding:var(--space-4) 0">
    <div style="font-size:.875rem;color:var(--c-text-muted)">
      Affichage de <strong><?= ($pagination['page'] - 1) * $pagination['per_page'] + 1 ?></strong>
      à <strong><?= min($pagination['page'] * $pagination['per_page'], $pagination['total']) ?></strong>
      sur <strong><?= number_format($pagination['total']) ?></strong> étudiants
    </div>
    <nav>
      <div class="sc-pagination">
        <?php if ($pagination['has_prev']): ?>
          <a href="?page=<?= $pagination['page'] - 1 ?>&search=<?= urlencode($search) ?>&dept=<?= urlencode($dept) ?>&level=<?= urlencode($level) ?>&status=<?= urlencode($status) ?>"
            class="sc-pagination__item">‹</a>
        <?php else: ?>
          <span class="sc-pagination__item disabled">‹</span>
        <?php endif; ?>

        <?php
        $start = max(1, $pagination['page'] - 2);
        $end   = min($pagination['total_pages'], $pagination['page'] + 2);
        for ($i = $start; $i <= $end; $i++):
        ?>
          <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&dept=<?= urlencode($dept) ?>&level=<?= urlencode($level) ?>&status=<?= urlencode($status) ?>"
            class="sc-pagination__item <?= $i === $pagination['page'] ? 'active' : '' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>

        <?php if ($pagination['has_next']): ?>
          <a href="?page=<?= $pagination['page'] + 1 ?>&search=<?= urlencode($search) ?>&dept=<?= urlencode($dept) ?>&level=<?= urlencode($level) ?>&status=<?= urlencode($status) ?>"
            class="sc-pagination__item">›</a>
        <?php else: ?>
          <span class="sc-pagination__item disabled">›</span>
        <?php endif; ?>
      </div>
    </nav>
  </div>
  <?php endif; ?>

<?php endif; ?>

<!-- Modal Import CSV -->
<div class="sc-modal-overlay" id="importModal">
  <div class="sc-modal" style="max-width:480px">
    <div class="sc-modal__header">
      <div class="sc-modal__title">
        <i class="fas fa-file-upload"></i> Importer des étudiants (CSV)
      </div>
      <button class="sc-modal__close" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="<?= url('admin/students/import') ?>" enctype="multipart/form-data" data-loading>
      <div class="sc-modal__body">
        <?= csrf_field() ?>

        <!-- Zone de dépôt -->
        <div id="dropZone"
          style="border:2px dashed var(--c-border);border-radius:var(--r-lg);padding:2rem;text-align:center;cursor:pointer;transition:.2s;margin-bottom:var(--space-5)"
          onclick="document.getElementById('csvInput').click()"
          ondragover="event.preventDefault();this.style.borderColor='var(--c-navy)'"
          ondragleave="this.style.borderColor='var(--c-border)'"
          ondrop="handleDrop(event)">
          <i class="fas fa-cloud-upload-alt" style="font-size:2rem;color:var(--c-text-muted);margin-bottom:.75rem;display:block"></i>
          <div style="font-weight:600;color:var(--c-navy);margin-bottom:.25rem">
            Cliquez ou glissez votre fichier CSV
          </div>
          <div style="font-size:.78rem;color:var(--c-text-muted)" id="fileName">
            Format : Prénom, Nom, Email, Département, Niveau, MotDePasse
          </div>
        </div>
        <input type="file" id="csvInput" name="csv_file" accept=".csv,.txt" style="display:none"
          onchange="document.getElementById('fileName').textContent = this.files[0]?.name || 'Aucun fichier'">

        <!-- Modèle de téléchargement -->
        <div style="background:rgba(11,43,79,.04);border-radius:var(--r-md);padding:var(--space-4)">
          <div style="font-size:.78rem;font-weight:700;color:var(--c-navy);margin-bottom:var(--space-2)">
            <i class="fas fa-info-circle me-1"></i> Format attendu (sans en-tête) :
          </div>
          <code style="font-size:.72rem;color:var(--c-text-muted);display:block;line-height:1.8">
            Dimitri,BALIGUINI,dimitri@iua.ci,Informatique,M1,MotDePasse<br>
            Aminata,KONÉ,aminata@iua.ci,Gestion,L3,MotDePasse
          </code>
        </div>
      </div>
      <div class="sc-modal__footer">
        <button type="button" class="sc-btn sc-btn--ghost" data-modal-close>Annuler</button>
        <button type="submit" class="sc-btn sc-btn--primary" data-loading-text="Import en cours...">
          <i class="fas fa-upload"></i> Importer
        </button>
      </div>
    </form>
  </div>
</div>

<script>
// Recherche avec debounce
let debounceTimer;
function debounceSubmit() {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => document.getElementById('filterForm').submit(), 500);
}

// Drag & drop CSV
function handleDrop(e) {
  e.preventDefault();
  document.getElementById('dropZone').style.borderColor = 'var(--c-border)';
  const file = e.dataTransfer.files[0];
  if (file) {
    const input = document.getElementById('csvInput');
    const dt    = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
    document.getElementById('fileName').textContent = file.name;
  }
}
</script>
