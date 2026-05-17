<?php
/**
 * @var array $professor
 * @var array $courses
 * @var array $stats
 */
$pageTitle = e($professor['first_name'] . ' ' . $professor['last_name']);
$initials  = strtoupper(substr($professor['first_name'],0,1).substr($professor['last_name'],0,1));
$statusColors = ['active'=>'#22c55e','on_leave'=>'#f59e0b','retired'=>'#94a3b8','terminated'=>'#ef4444'];
$sc = $statusColors[$professor['status'] ?? 'active'] ?? '#22c55e';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('professors') ?>">Professeurs</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span><?= e($professor['first_name'].' '.$professor['last_name']) ?></span>
    </div>
    <h1 class="sc-page-title">Profil de <span><?= e($professor['first_name']) ?></span></h1>
  </div>
  <div style="display:flex;gap:var(--space-3)">
    <a href="<?= url("admin/professors/{$professor['id']}/edit") ?>" class="sc-btn sc-btn--outline">
      <i class="fas fa-pen"></i> Modifier
    </a>
    <button class="sc-btn sc-btn--danger sc-btn--sm"
      data-confirm="Supprimer ce professeur ?"
      data-form="delForm">
      <i class="fas fa-trash"></i>
    </button>
    <form id="delForm" method="POST" action="<?= url("admin/professors/{$professor['id']}") ?>" style="display:none">
      <?= csrf_field() ?><?= method_field('DELETE') ?>
    </form>
  </div>
</div>

<div style="display:grid;grid-template-columns:280px 1fr;gap:var(--space-6)">

  <!-- Colonne gauche -->
  <div style="display:flex;flex-direction:column;gap:var(--space-5)">

    <!-- Carte identité -->
    <div class="sc-card">
      <div style="padding:var(--space-8) var(--space-6);text-align:center;border-bottom:1px solid var(--c-border-light)">
        <?php if (!empty($professor['avatar'])): ?>
          <img src="<?= e($professor['avatar']) ?>"
            style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:4px solid <?= $sc ?>30;margin:0 auto var(--space-4)">
        <?php else: ?>
          <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,<?= $sc ?>,<?= $sc ?>88);display:flex;align-items:center;justify-content:center;margin:0 auto var(--space-4);font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:#fff">
            <?= $initials ?>
          </div>
        <?php endif; ?>
        <h2 style="font-family:var(--font-display);font-weight:700;color:var(--c-navy);font-size:1.1rem;margin-bottom:4px">
          <?= e($professor['first_name'].' '.$professor['last_name']) ?>
        </h2>
        <div style="font-size:.8rem;color:var(--c-text-muted);margin-bottom:var(--space-3)"><?= e($professor['employee_id']) ?></div>
        <span class="sc-badge" style="background:<?= $sc ?>18;color:<?= $sc ?>">
          <?= ucfirst(str_replace('_',' ',$professor['status']??'active')) ?>
        </span>
        <?php if ($professor['qualification']): ?>
          <div style="margin-top:var(--space-3);font-size:.78rem;color:var(--c-navy-light);font-weight:600">
            <?= e($professor['qualification']) ?>
          </div>
        <?php endif; ?>
      </div>
      <div style="padding:var(--space-5)">
        <?php $infos = [
          ['icon'=>'fa-envelope',    'label'=>'Email',      'value'=> $professor['email']],
          ['icon'=>'fa-phone',       'label'=>'Téléphone',  'value'=> $professor['phone'] ?? '—'],
          ['icon'=>'fa-building',    'label'=>'Département','value'=> $professor['department'] ?? '—'],
          ['icon'=>'fa-flask',       'label'=>'Spécialité', 'value'=> $professor['specialization'] ?? '—'],
          ['icon'=>'fa-map-marker-alt','label'=>'Bureau',   'value'=> $professor['office_location'] ?? '—'],
          ['icon'=>'fa-clock',       'label'=>'Heures bur.','value'=> $professor['office_hours'] ?? '—'],
          ['icon'=>'fa-calendar',    'label'=>'Embauche',   'value'=> $professor['hire_date'] ? format_date($professor['hire_date']) : '—'],
        ];
        foreach ($infos as $info): ?>
        <div style="display:flex;align-items:flex-start;gap:var(--space-3);padding:var(--space-3) 0;border-bottom:1px solid var(--c-border-light)">
          <div style="width:28px;height:28px;border-radius:var(--r-sm);background:rgba(11,43,79,.07);display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:2px">
            <i class="fas <?= $info['icon'] ?>" style="font-size:.75rem;color:var(--c-navy-light)"></i>
          </div>
          <div style="min-width:0">
            <div style="font-size:.65rem;color:var(--c-text-light);text-transform:uppercase;letter-spacing:.05em"><?= $info['label'] ?></div>
            <div style="font-size:.82rem;font-weight:500;color:var(--c-text)"><?= e($info['value']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Stats -->
    <div class="sc-card">
      <div class="sc-card__header"><h3 class="sc-card__title"><i class="fas fa-chart-bar"></i> Statistiques</h3></div>
      <div class="sc-card__body">
        <?php $statItems = [
          ['val'=>$stats['total_courses'],  'lbl'=>'Cours enseignés',  'icon'=>'fa-book-open',  'color'=>'#3b82f6'],
          ['val'=>$stats['total_students'], 'lbl'=>'Étudiants formés', 'icon'=>'fa-users',      'color'=>'#22c55e'],
          ['val'=>$stats['avg_grade'] ? $stats['avg_grade'].'/20' : '—', 'lbl'=>'Moyenne classe','icon'=>'fa-chart-bar','color'=>'#f59e0b'],
          ['val'=>$stats['pending_grades'], 'lbl'=>'Notes en attente', 'icon'=>'fa-pen',        'color'=>$stats['pending_grades']>0?'#ef4444':'#94a3b8'],
        ];
        foreach ($statItems as $si): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:var(--space-3) 0;border-bottom:1px solid var(--c-border-light)">
          <div style="display:flex;align-items:center;gap:var(--space-3)">
            <div style="width:28px;height:28px;border-radius:var(--r-sm);background:<?= $si['color'] ?>15;display:flex;align-items:center;justify-content:center">
              <i class="fas <?= $si['icon'] ?>" style="color:<?= $si['color'] ?>;font-size:.75rem"></i>
            </div>
            <span style="font-size:.82rem;color:var(--c-text-muted)"><?= $si['lbl'] ?></span>
          </div>
          <span style="font-weight:700;color:var(--c-navy)"><?= $si['val'] ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

  </div>

  <!-- Colonne droite : Cours -->
  <div>
    <div class="sc-card">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-book-open"></i> Cours enseignés</h3>
        <span class="sc-badge sc-badge--neutral"><?= count($courses) ?> cours</span>
      </div>

      <?php if (empty($courses)): ?>
        <div style="padding:3rem;text-align:center;color:var(--c-text-muted)">
          <i class="fas fa-book" style="font-size:2rem;opacity:.3;display:block;margin-bottom:1rem"></i>
          Aucun cours assigné
        </div>
      <?php else: ?>
      <div class="sc-table-wrap" style="border:none;border-radius:0;box-shadow:none">
        <table class="sc-table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Cours</th>
              <th style="text-align:center">Crédits</th>
              <th style="text-align:center">Sem.</th>
              <th style="text-align:center">Inscrits</th>
              <th style="text-align:center">Moyenne</th>
              <th style="text-align:center">Quiz</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($courses as $c):
              $cAvg = $c['avg_grade'] ? round($c['avg_grade'],1) : null;
            ?>
            <tr>
              <td>
                <code style="font-size:.78rem;background:rgba(11,43,79,.06);padding:3px 7px;border-radius:4px;font-weight:600">
                  <?= e($c['code']) ?>
                </code>
              </td>
              <td style="max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                <?= e($c['title']) ?>
              </td>
              <td style="text-align:center;font-size:.85rem"><?= $c['credits'] ?></td>
              <td style="text-align:center">
                <span class="sc-badge sc-badge--neutral sc-badge--sm">S<?= $c['semester'] ?></span>
              </td>
              <td style="text-align:center;font-size:.85rem">
                <span style="font-weight:600;color:var(--c-navy)"><?= $c['enrolled_count'] ?></span>
                <span style="color:var(--c-text-muted);font-size:.72rem">/<?= $c['capacity'] ?></span>
              </td>
              <td style="text-align:center;font-weight:700;
                color:<?= $cAvg ? ($cAvg>=10?'var(--c-success)':'var(--c-danger)') : 'var(--c-text-muted)' ?>">
                <?= $cAvg ? $cAvg.'/20' : '—' ?>
              </td>
              <td style="text-align:center">
                <span class="sc-badge sc-badge--<?= $c['quiz_count']>0?'info':'neutral' ?>">
                  <?= $c['quiz_count'] ?>
                </span>
              </td>
              <td>
                <div style="display:flex;gap:var(--space-2)">
                  <a href="<?= url("courses/{$c['id']}") ?>" class="sc-btn sc-btn--ghost sc-btn--sm" title="Voir">
                    <i class="fas fa-eye"></i>
                  </a>
                  <a href="<?= url("grades/course/{$c['id']}") ?>" class="sc-btn sc-btn--ghost sc-btn--sm" title="Notes">
                    <i class="fas fa-pen"></i>
                  </a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

</div>
