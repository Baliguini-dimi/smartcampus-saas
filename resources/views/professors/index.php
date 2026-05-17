<?php
/**
 * @var array  $professors
 * @var array  $pagination
 * @var array  $filters
 * @var string $search
 * @var string $dept
 * @var string $status
 */
$pageTitle = 'Professeurs';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Professeurs</span>
    </div>
    <h1 class="sc-page-title">
      <span>Professeurs</span>
      <span style="font-size:1rem;font-weight:500;color:var(--c-text-muted);margin-left:var(--space-3)">
        <?= number_format($pagination['total']) ?> au total
      </span>
    </h1>
  </div>
  <a href="<?= url('admin/professors/create') ?>" class="sc-btn sc-btn--primary">
    <i class="fas fa-user-plus"></i> Ajouter un professeur
  </a>
</div>

<!-- Filtres -->
<div class="sc-card" style="margin-bottom:var(--space-6)">
  <div class="sc-card__body">
    <form method="GET" action="<?= url('professors') ?>" id="filterForm">
      <div style="display:grid;grid-template-columns:1fr auto auto auto;gap:var(--space-4);align-items:end">
        <div>
          <label class="sc-label">Rechercher</label>
          <div class="sc-input-group">
            <i class="fas fa-search sc-input-group__icon"></i>
            <input type="text" name="search" class="sc-input"
              placeholder="Nom, matricule, email, spécialisation..."
              value="<?= e($search) ?>" oninput="debounceSubmit()">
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
          <label class="sc-label">Statut</label>
          <select name="status" class="sc-select" onchange="this.form.submit()">
            <option value="">Tous</option>
            <option value="active"   <?= $status === 'active'    ? 'selected' : '' ?>>Actif</option>
            <option value="on_leave" <?= $status === 'on_leave'  ? 'selected' : '' ?>>En congé</option>
            <option value="retired"  <?= $status === 'retired'   ? 'selected' : '' ?>>Retraité</option>
          </select>
        </div>
        <?php if ($search || $dept || $status): ?>
        <div>
          <label class="sc-label" style="opacity:0">.</label>
          <a href="<?= url('professors') ?>" class="sc-btn sc-btn--ghost sc-btn--full">
            <i class="fas fa-times"></i>
          </a>
        </div>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Liste -->
<?php if (empty($professors)): ?>
  <div style="text-align:center;padding:4rem;background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg)">
    <div style="font-size:3rem;opacity:.3;margin-bottom:1rem">👨‍🏫</div>
    <h3 style="font-family:var(--font-display);color:var(--c-navy);margin-bottom:.5rem">
      <?= $search ? 'Aucun résultat' : 'Aucun professeur' ?>
    </h3>
    <p style="color:var(--c-text-muted);margin-bottom:1.5rem">
      <?= $search ? "Aucun professeur pour « " . e($search) . " »" : "Commencez par ajouter un professeur." ?>
    </p>
    <?php if (!$search): ?>
      <a href="<?= url('admin/professors/create') ?>" class="sc-btn sc-btn--primary">
        <i class="fas fa-user-plus"></i> Ajouter le premier professeur
      </a>
    <?php endif; ?>
  </div>
<?php else: ?>

  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:var(--space-5);margin-bottom:var(--space-6)">
    <?php foreach ($professors as $p):
      $initials = strtoupper(substr($p['first_name'],0,1).substr($p['last_name'],0,1));
      $statusColors = ['active'=>'#22c55e','on_leave'=>'#f59e0b','retired'=>'#94a3b8','terminated'=>'#ef4444'];
      $sc = $statusColors[$p['status'] ?? 'active'] ?? '#94a3b8';
    ?>
    <div class="sc-card"
      style="cursor:pointer"
      onclick="window.location='<?= url("professors/{$p['id']}") ?>'"
      onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='var(--shadow-md)'"
      onmouseout="this.style.transform='';this.style.boxShadow=''">

      <div style="padding:var(--space-5)">
        <div style="display:flex;align-items:flex-start;gap:var(--space-4)">
          <?php if (!empty($p['avatar'])): ?>
            <img src="<?= e($p['avatar']) ?>" class="sc-avatar sc-avatar--lg"
              style="border:3px solid <?= $sc ?>25">
          <?php else: ?>
            <div class="sc-avatar-placeholder sc-avatar-placeholder--lg"
              style="background:linear-gradient(135deg,<?= $sc ?>,<?= $sc ?>88)">
              <?= $initials ?>
            </div>
          <?php endif; ?>

          <div style="flex:1;min-width:0">
            <h3 style="font-family:var(--font-display);font-weight:700;color:var(--c-navy);
              white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:.95rem">
              <?= e($p['first_name'] . ' ' . $p['last_name']) ?>
            </h3>
            <div style="font-size:.75rem;color:var(--c-text-muted);margin-top:2px">
              <?= e($p['employee_id']) ?>
            </div>
            <?php if ($p['specialization']): ?>
              <div style="font-size:.78rem;color:var(--c-navy-light);margin-top:4px;font-style:italic">
                <?= e(str_limit($p['specialization'], 40)) ?>
              </div>
            <?php endif; ?>
            <div style="margin-top:6px">
              <span class="sc-badge" style="background:<?= $sc ?>18;color:<?= $sc ?>;font-size:.68rem">
                <?= ucfirst(str_replace('_',' ', $p['status'] ?? 'active')) ?>
              </span>
            </div>
          </div>
        </div>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3);margin-top:var(--space-5);padding-top:var(--space-4);border-top:1px solid var(--c-border-light)">
          <div style="display:flex;align-items:center;gap:var(--space-2)">
            <div style="width:28px;height:28px;border-radius:var(--r-sm);background:rgba(59,130,246,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="fas fa-book-open" style="color:#3b82f6;font-size:.75rem"></i>
            </div>
            <div>
              <div style="font-size:.9rem;font-weight:700;color:var(--c-navy)"><?= $p['active_courses'] ?? 0 ?></div>
              <div style="font-size:.65rem;color:var(--c-text-muted)">cours actifs</div>
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:var(--space-2)">
            <div style="width:28px;height:28px;border-radius:var(--r-sm);background:rgba(34,197,94,.1);display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="fas fa-users" style="color:#22c55e;font-size:.75rem"></i>
            </div>
            <div>
              <div style="font-size:.9rem;font-weight:700;color:var(--c-navy)"><?= $p['total_students'] ?? 0 ?></div>
              <div style="font-size:.65rem;color:var(--c-text-muted)">étudiants</div>
            </div>
          </div>
        </div>

        <!-- Département -->
        <?php if ($p['department']): ?>
          <div style="display:flex;align-items:center;gap:var(--space-2);margin-top:var(--space-3)">
            <i class="fas fa-building" style="color:var(--c-text-muted);font-size:.75rem;width:14px"></i>
            <span style="font-size:.78rem;color:var(--c-text-muted)"><?= e($p['department']) ?></span>
          </div>
        <?php endif; ?>
      </div>

      <!-- Footer actions -->
      <div style="padding:var(--space-3) var(--space-5);border-top:1px solid var(--c-border-light);display:flex;gap:var(--space-2);justify-content:flex-end"
        onclick="event.stopPropagation()">
        <a href="<?= url("professors/{$p['id']}") ?>" class="sc-btn sc-btn--ghost sc-btn--sm" title="Voir">
          <i class="fas fa-eye"></i>
        </a>
        <a href="<?= url("admin/professors/{$p['id']}/edit") ?>" class="sc-btn sc-btn--ghost sc-btn--sm" title="Modifier">
          <i class="fas fa-pen"></i>
        </a>
        <button class="sc-btn sc-btn--danger sc-btn--sm"
          data-confirm="Supprimer le professeur <?= e($p['first_name'].' '.$p['last_name']) ?> ?"
          data-form="del-<?= $p['id'] ?>"
          title="Supprimer">
          <i class="fas fa-trash"></i>
        </button>
        <form id="del-<?= $p['id'] ?>" method="POST"
          action="<?= url("admin/professors/{$p['id']}") ?>" style="display:none">
          <?= csrf_field() ?><?= method_field('DELETE') ?>
        </form>
      </div>

    </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if ($pagination['total_pages'] > 1): ?>
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:var(--space-4)">
    <div style="font-size:.875rem;color:var(--c-text-muted)">
      <?= ($pagination['page']-1)*$pagination['per_page']+1 ?>
      — <?= min($pagination['page']*$pagination['per_page'], $pagination['total']) ?>
      sur <?= $pagination['total'] ?>
    </div>
    <nav><div class="sc-pagination">
      <?php if ($pagination['has_prev']): ?>
        <a href="?page=<?= $pagination['page']-1 ?>&search=<?= urlencode($search) ?>" class="sc-pagination__item">‹</a>
      <?php else: ?>
        <span class="sc-pagination__item disabled">‹</span>
      <?php endif; ?>
      <?php for ($i=max(1,$pagination['page']-2); $i<=min($pagination['total_pages'],$pagination['page']+2); $i++): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
          class="sc-pagination__item <?= $i===$pagination['page']?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
      <?php if ($pagination['has_next']): ?>
        <a href="?page=<?= $pagination['page']+1 ?>&search=<?= urlencode($search) ?>" class="sc-pagination__item">›</a>
      <?php else: ?>
        <span class="sc-pagination__item disabled">›</span>
      <?php endif; ?>
    </div></nav>
  </div>
  <?php endif; ?>

<?php endif; ?>

<script>
let t; function debounceSubmit(){clearTimeout(t);t=setTimeout(()=>document.getElementById('filterForm').submit(),500);}
</script>
