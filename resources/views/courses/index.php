<?php
/**
 * @var array  $courses
 * @var array  $pagination
 * @var array  $filters
 * @var string $search
 * @var string $dept
 * @var string $semester
 * @var string $level
 * @var string $status
 * @var bool   $isProfView
 */
$pageTitle = $isProfView ? 'Mes cours' : 'Cours';
$canEdit   = has_role('admin');
?>

<!-- En-tête -->
<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span><?= $pageTitle ?></span>
    </div>
    <h1 class="sc-page-title">
      <span><?= $pageTitle ?></span>
      <span style="font-size:1rem;font-weight:500;color:var(--c-text-muted);margin-left:var(--space-3)">
        <?= number_format($pagination['total']) ?> au total
      </span>
    </h1>
  </div>

  <?php if ($canEdit): ?>
  <a href="<?= url('admin/courses/create') ?>" class="sc-btn sc-btn--primary">
    <i class="fas fa-plus"></i> Nouveau cours
  </a>
  <?php endif; ?>
</div>

<!-- Filtres -->
<?php if (!$isProfView): ?>
<div class="sc-card" style="margin-bottom:var(--space-6)">
  <div class="sc-card__body">
    <form method="GET" action="<?= url('courses') ?>" id="filterForm">
      <div style="display:grid;grid-template-columns:1fr auto auto auto auto auto;gap:var(--space-4);align-items:end">

        <div>
          <label class="sc-label">Rechercher</label>
          <div class="sc-input-group">
            <i class="fas fa-search sc-input-group__icon"></i>
            <input type="text" name="search" class="sc-input"
              placeholder="Code, titre, professeur..."
              value="<?= e($search) ?>"
              oninput="debounceSubmit()">
          </div>
        </div>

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

        <div>
          <label class="sc-label">Semestre</label>
          <select name="semester" class="sc-select" onchange="this.form.submit()">
            <option value="">Tous</option>
            <?php foreach ($filters['semesters'] as $s): ?>
              <option value="<?= $s['semester'] ?>" <?= $semester == $s['semester'] ? 'selected' : '' ?>>
                Semestre <?= $s['semester'] ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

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

        <div>
          <label class="sc-label">Statut</label>
          <select name="status" class="sc-select" onchange="this.form.submit()">
            <option value="active"    <?= $status === 'active'   ? 'selected' : '' ?>>Actif</option>
            <option value="inactive"  <?= $status === 'inactive' ? 'selected' : '' ?>>Inactif</option>
            <option value="archived"  <?= $status === 'archived' ? 'selected' : '' ?>>Archivé</option>
            <option value=""                                                         >Tous</option>
          </select>
        </div>

        <?php if ($search || $dept || $semester || $level): ?>
        <div>
          <label class="sc-label" style="opacity:0">.</label>
          <a href="<?= url('courses') ?>" class="sc-btn sc-btn--ghost sc-btn--full">
            <i class="fas fa-times"></i>
          </a>
        </div>
        <?php endif; ?>

      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Liste des cours -->
<?php if (empty($courses)): ?>
  <div style="text-align:center;padding:4rem 2rem;background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg)">
    <div style="font-size:3rem;margin-bottom:1rem;opacity:.3">📚</div>
    <h3 style="font-family:var(--font-display);color:var(--c-navy);margin-bottom:.5rem">
      <?= $search ? 'Aucun résultat' : 'Aucun cours' ?>
    </h3>
    <p style="color:var(--c-text-muted);font-size:.9rem;margin-bottom:1.5rem">
      <?= $search ? "Aucun cours ne correspond à « " . e($search) . " »" : "Commencez par créer des cours." ?>
    </p>
    <?php if ($canEdit && !$search): ?>
      <a href="<?= url('admin/courses/create') ?>" class="sc-btn sc-btn--primary">
        <i class="fas fa-plus"></i> Créer le premier cours
      </a>
    <?php endif; ?>
  </div>

<?php else: ?>

  <!-- Grille de cours -->
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:var(--space-5);margin-bottom:var(--space-6)">
    <?php foreach ($courses as $c):
      $avg      = $c['avg_grade'] ? round($c['avg_grade'], 1) : null;
      $fillPct  = $c['capacity'] > 0 ? min(100, round($c['enrolled_count'] / $c['capacity'] * 100)) : 0;
      $fillColor= $fillPct >= 90 ? 'var(--c-danger)' : ($fillPct >= 70 ? 'var(--c-warning)' : 'var(--c-success)');
      $typeColors = ['CM'=>'#3b82f6','TD'=>'#22c55e','TP'=>'#f59e0b','Mixte'=>'#7c3aed'];
      $tc = $typeColors[$c['type'] ?? 'CM'] ?? '#3b82f6';
    ?>
    <div class="sc-card"
      style="cursor:pointer;display:flex;flex-direction:column"
      onclick="window.location='<?= url("courses/{$c['id']}") ?>'"
      onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='var(--shadow-md)'"
      onmouseout="this.style.transform='';this.style.boxShadow=''">

      <!-- Top coloré -->
      <div style="height:5px;background:linear-gradient(90deg,<?= $tc ?>,<?= $tc ?>88)"></div>

      <!-- Header -->
      <div style="padding:var(--space-5);border-bottom:1px solid var(--c-border-light)">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:var(--space-3)">
          <div style="flex:1;min-width:0">
            <!-- Code + Type -->
            <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-2)">
              <code style="font-size:.75rem;background:<?= $tc ?>15;color:<?= $tc ?>;padding:3px 8px;border-radius:4px;font-weight:700">
                <?= e($c['code']) ?>
              </code>
              <span style="font-size:.68rem;color:var(--c-text-muted);font-weight:500">
                <?= e($c['type'] ?? 'CM') ?>
              </span>
            </div>
            <!-- Titre -->
            <h3 style="font-family:var(--font-display);font-size:.95rem;font-weight:700;color:var(--c-navy);line-height:1.3;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical">
              <?= e($c['title']) ?>
            </h3>
          </div>
          <!-- Crédits -->
          <div style="text-align:center;background:rgba(11,43,79,.06);border-radius:var(--r-md);padding:6px 10px;flex-shrink:0">
            <div style="font-family:var(--font-display);font-size:1.1rem;font-weight:800;color:var(--c-navy)"><?= $c['credits'] ?></div>
            <div style="font-size:.6rem;color:var(--c-text-muted);text-transform:uppercase;letter-spacing:.05em">crédits</div>
          </div>
        </div>
      </div>

      <!-- Body -->
      <div style="padding:var(--space-4) var(--space-5);flex:1">

        <!-- Professeur -->
        <div style="display:flex;align-items:center;gap:var(--space-2);margin-bottom:var(--space-4)">
          <?php if (!empty($c['prof_avatar'])): ?>
            <img src="<?= e($c['prof_avatar']) ?>" class="sc-avatar sc-avatar--xs">
          <?php else: ?>
            <div style="width:22px;height:22px;border-radius:50%;background:var(--grad-navy);display:flex;align-items:center;justify-content:center">
              <i class="fas fa-chalkboard-teacher" style="color:#fff;font-size:.55rem"></i>
            </div>
          <?php endif; ?>
          <span style="font-size:.8rem;color:var(--c-text-muted)">
            <?= $c['professor_name'] ? e($c['professor_name']) : '<em>Non assigné</em>' ?>
          </span>
        </div>

        <!-- Stats rapides -->
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:var(--space-3);text-align:center;margin-bottom:var(--space-4)">
          <div>
            <div style="font-size:.9rem;font-weight:700;color:var(--c-navy)"><?= $c['enrolled_count'] ?></div>
            <div style="font-size:.65rem;color:var(--c-text-muted)">inscrits</div>
          </div>
          <div>
            <div style="font-size:.9rem;font-weight:700;color:var(--c-navy)">S<?= $c['semester'] ?></div>
            <div style="font-size:.65rem;color:var(--c-text-muted)">semestre</div>
          </div>
          <div>
            <div style="font-size:.9rem;font-weight:700;color:<?= $avg ? ($avg >= 10 ? 'var(--c-success)' : 'var(--c-danger)') : 'var(--c-text-muted)' ?>">
              <?= $avg ? $avg . '/20' : '—' ?>
            </div>
            <div style="font-size:.65rem;color:var(--c-text-muted)">moyenne</div>
          </div>
        </div>

        <!-- Barre de remplissage -->
        <div>
          <div style="display:flex;justify-content:space-between;font-size:.68rem;color:var(--c-text-muted);margin-bottom:4px">
            <span>Capacité</span>
            <span style="color:<?= $fillColor ?>;font-weight:600"><?= $c['enrolled_count'] ?>/<?= $c['capacity'] ?></span>
          </div>
          <div style="height:5px;background:var(--c-border);border-radius:var(--r-full)">
            <div style="height:100%;width:<?= $fillPct ?>%;background:<?= $fillColor ?>;border-radius:var(--r-full);transition:.8s"></div>
          </div>
        </div>
      </div>

      <!-- Footer actions -->
      <?php if ($canEdit || has_role('professor')): ?>
      <div style="padding:var(--space-3) var(--space-5);border-top:1px solid var(--c-border-light);display:flex;gap:var(--space-2);justify-content:flex-end"
        onclick="event.stopPropagation()">
        <a href="<?= url("courses/{$c['id']}") ?>" class="sc-btn sc-btn--ghost sc-btn--sm" title="Voir">
          <i class="fas fa-eye"></i>
        </a>
        <?php if ($canEdit): ?>
        <a href="<?= url("admin/courses/{$c['id']}/edit") ?>" class="sc-btn sc-btn--ghost sc-btn--sm" title="Modifier">
          <i class="fas fa-pen"></i>
        </a>
        <button class="sc-btn sc-btn--danger sc-btn--sm"
          data-confirm="Archiver le cours « <?= e($c['title']) ?> » ?"
          data-form="archive-<?= $c['id'] ?>"
          title="Archiver">
          <i class="fas fa-archive"></i>
        </button>
        <form id="archive-<?= $c['id'] ?>" method="POST" action="<?= url("admin/courses/{$c['id']}") ?>" style="display:none">
          <?= csrf_field() ?><?= method_field('DELETE') ?>
        </form>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:var(--space-4)">
    <div style="font-size:.875rem;color:var(--c-text-muted)">
      Affichage <?= ($pagination['page'] - 1) * $pagination['per_page'] + 1 ?>
      — <?= min($pagination['page'] * $pagination['per_page'], $pagination['total']) ?>
      sur <?= number_format($pagination['total']) ?>
    </div>
    <nav>
      <div class="sc-pagination">
        <?php if ($pagination['has_prev']): ?>
          <a href="?page=<?= $pagination['page'] - 1 ?>&search=<?= urlencode($search) ?>" class="sc-pagination__item">‹</a>
        <?php else: ?>
          <span class="sc-pagination__item disabled">‹</span>
        <?php endif; ?>
        <?php for ($i = max(1,$pagination['page']-2); $i <= min($pagination['total_pages'],$pagination['page']+2); $i++): ?>
          <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
            class="sc-pagination__item <?= $i === $pagination['page'] ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($pagination['has_next']): ?>
          <a href="?page=<?= $pagination['page'] + 1 ?>&search=<?= urlencode($search) ?>" class="sc-pagination__item">›</a>
        <?php else: ?>
          <span class="sc-pagination__item disabled">›</span>
        <?php endif; ?>
      </div>
    </nav>
  </div>
  <?php endif; ?>

<?php endif; ?>

<script>
let debounceTimer;
function debounceSubmit() {
  clearTimeout(debounceTimer);
  debounceTimer = setTimeout(() => document.getElementById('filterForm').submit(), 500);
}
</script>
