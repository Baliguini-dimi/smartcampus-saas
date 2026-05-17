<?php
/**
 * @var array $student
 * @var array $courses
 * @var array $stats
 * @var array $progress
 */
$canEdit  = has_role('admin');
$initials = strtoupper(substr($student['first_name'], 0, 1) . substr($student['last_name'], 0, 1));
$statusColors = ['active'=>'#22c55e','suspended'=>'#f59e0b','graduated'=>'#3b82f6','dropped'=>'#ef4444'];
$sc = $statusColors[$student['status']] ?? '#94a3b8';
$avg = $stats['avg_grade'];
?>

<!-- En-tête -->
<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('students') ?>">Étudiants</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span><?= e($student['first_name'] . ' ' . $student['last_name']) ?></span>
    </div>
    <h1 class="sc-page-title">
      Profil de <span><?= e($student['first_name']) ?></span>
    </h1>
  </div>
  <?php if ($canEdit): ?>
  <div style="display:flex;gap:var(--space-3)">
    <a href="<?= url("admin/students/{$student['id']}/edit") ?>" class="sc-btn sc-btn--outline">
      <i class="fas fa-pen"></i> Modifier
    </a>
    <button class="sc-btn sc-btn--danger"
      data-confirm="Supprimer définitivement cet étudiant ?"
      data-form="deleteForm">
      <i class="fas fa-trash"></i>
    </button>
    <form id="deleteForm" method="POST" action="<?= url("admin/students/{$student['id']}") ?>" style="display:none">
      <?= csrf_field() ?><?= method_field('DELETE') ?>
    </form>
  </div>
  <?php endif; ?>
</div>

<!-- Grille principale -->
<div style="display:grid;grid-template-columns:300px 1fr;gap:var(--space-6)">

  <!-- ── Colonne gauche : carte profil ─────────────────────────── -->
  <div style="display:flex;flex-direction:column;gap:var(--space-5)">

    <!-- Carte identité -->
    <div class="sc-card">
      <div style="padding:var(--space-8) var(--space-6);text-align:center;border-bottom:1px solid var(--c-border-light)">
        <!-- Avatar -->
        <?php if (!empty($student['avatar'])): ?>
          <img src="<?= e($student['avatar']) ?>" alt="Avatar"
            style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:4px solid <?= $sc ?>30;margin:0 auto var(--space-4)">
        <?php else: ?>
          <div style="width:90px;height:90px;border-radius:50%;background:linear-gradient(135deg,<?= $sc ?>,<?= $sc ?>88);display:flex;align-items:center;justify-content:center;margin:0 auto var(--space-4);font-family:var(--font-display);font-size:1.8rem;font-weight:800;color:#fff">
            <?= $initials ?>
          </div>
        <?php endif; ?>

        <h2 style="font-family:var(--font-display);font-weight:700;color:var(--c-navy);font-size:1.1rem;margin-bottom:4px">
          <?= e($student['first_name'] . ' ' . $student['last_name']) ?>
        </h2>
        <div style="font-size:.8rem;color:var(--c-text-muted);margin-bottom:var(--space-3)">
          <?= e($student['matricule']) ?>
        </div>
        <span class="sc-badge" style="background:<?= $sc ?>18;color:<?= $sc ?>">
          <?= ucfirst($student['status'] ?? 'active') ?>
        </span>
      </div>

      <!-- Infos -->
      <div style="padding:var(--space-5)">
        <?php $infos = [
          ['icon'=>'fa-envelope',       'label'=>'Email',      'value'=> $student['email']],
          ['icon'=>'fa-phone',          'label'=>'Téléphone',  'value'=> $student['phone'] ?? '—'],
          ['icon'=>'fa-building',       'label'=>'Département','value'=> $student['department'] ?? '—'],
          ['icon'=>'fa-graduation-cap', 'label'=>'Niveau',     'value'=> $student['level'] ?? '—'],
          ['icon'=>'fa-book',           'label'=>'Filière',    'value'=> $student['field_of_study'] ?? '—'],
          ['icon'=>'fa-calendar',       'label'=>'Inscription','value'=> $student['enrollment_date'] ? format_date($student['enrollment_date']) : '—'],
          ['icon'=>'fa-clock',          'label'=>'Dernière connexion', 'value'=> $student['last_login_at'] ? time_ago($student['last_login_at']) : 'Jamais'],
        ];
        foreach ($infos as $info): ?>
        <div style="display:flex;align-items:center;gap:var(--space-3);padding:var(--space-3) 0;border-bottom:1px solid var(--c-border-light)">
          <div style="width:30px;height:30px;border-radius:var(--r-sm);background:rgba(11,43,79,.07);display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i class="fas <?= $info['icon'] ?>" style="font-size:.8rem;color:var(--c-navy-light)"></i>
          </div>
          <div style="min-width:0">
            <div style="font-size:.68rem;color:var(--c-text-light);text-transform:uppercase;letter-spacing:.05em"><?= $info['label'] ?></div>
            <div style="font-size:.82rem;font-weight:500;color:var(--c-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
              <?= e($info['value']) ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Carte Gamification -->
    <div class="sc-card">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-star"></i> Progression</h3>
      </div>
      <div class="sc-card__body">
        <div style="text-align:center;margin-bottom:var(--space-5)">
          <div style="font-family:var(--font-display);font-size:2rem;font-weight:800;color:var(--c-gold-dark)">
            Niv. <?= $student['level'] ?? 1 ?>
          </div>
          <div style="font-size:.78rem;color:var(--c-text-muted)"><?= number_format($student['xp_points'] ?? 0) ?> XP</div>
        </div>
        <div class="sc-xp-bar" style="margin-bottom:var(--space-5)">
          <div class="sc-xp-bar__fill" style="width:<?= min(100, (($student['xp_points'] ?? 0) % 500) / 5) ?>%"></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3);text-align:center">
          <div style="padding:var(--space-3);background:rgba(239,68,68,.07);border-radius:var(--r-md)">
            <div style="font-size:1.2rem;font-weight:800;color:var(--c-danger)"><?= $student['streak_days'] ?? 0 ?></div>
            <div style="font-size:.7rem;color:var(--c-text-muted)">Jours streak 🔥</div>
          </div>
          <div style="padding:var(--space-3);background:rgba(255,179,71,.1);border-radius:var(--r-md)">
            <div style="font-size:1.2rem;font-weight:800;color:var(--c-gold-dark)"><?= $stats['badges'] ?></div>
            <div style="font-size:.7rem;color:var(--c-text-muted)">Badges 🏅</div>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- ── Colonne droite ─────────────────────────────────────────── -->
  <div style="display:flex;flex-direction:column;gap:var(--space-6)">

    <!-- Cartes stats académiques -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:var(--space-4)">
      <?php
      $statCards = [
        ['value' => $avg ? $avg . '/20' : '—',          'label' => 'Moyenne',       'icon' => 'fa-chart-bar',  'color' => $avg ? ($avg >= 10 ? '#22c55e' : '#ef4444') : '#94a3b8'],
        ['value' => $stats['course_count'] ?? $stats['total_grades'], 'label' => 'Cours suivis',   'icon' => 'fa-book-open',  'color' => '#3b82f6'],
        ['value' => $stats['passing_courses'],            'label' => 'Cours validés', 'icon' => 'fa-check-circle','color' => '#22c55e'],
        ['value' => ($stats['attendance_rate'] ?? 100) . '%', 'label' => 'Présence',  'icon' => 'fa-calendar-check','color' => '#f59e0b'],
      ];
      foreach ($statCards as $sc2):
      ?>
      <div style="background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg);padding:var(--space-5);text-align:center;border-top:3px solid <?= $sc2['color'] ?>">
        <i class="fas <?= $sc2['icon'] ?>" style="font-size:1.3rem;color:<?= $sc2['color'] ?>;margin-bottom:var(--space-2);display:block"></i>
        <div style="font-family:var(--font-display);font-size:1.4rem;font-weight:800;color:var(--c-navy)"><?= $sc2['value'] ?></div>
        <div style="font-size:.72rem;color:var(--c-text-muted)"><?= $sc2['label'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Onglets -->
    <div>
      <!-- Tab triggers -->
      <div style="display:flex;gap:var(--space-1);border-bottom:2px solid var(--c-border);margin-bottom:var(--space-5)">
        <?php foreach ([
          ['id'=>'courses',  'label'=>'Cours & Notes',  'icon'=>'fa-book'],
          ['id'=>'progress', 'label'=>'Progression',    'icon'=>'fa-chart-line'],
        ] as $i => $tab): ?>
        <button data-tab-trigger="<?= $tab['id'] ?>" data-tab-group="student"
          class="sc-btn sc-btn--ghost sc-btn--sm <?= $i === 0 ? 'active' : '' ?>"
          style="border-radius:var(--r-sm) var(--r-sm) 0 0;border-bottom:none;<?= $i === 0 ? 'background:var(--c-navy);color:#fff' : '' ?>">
          <i class="fas <?= $tab['icon'] ?>"></i> <?= $tab['label'] ?>
        </button>
        <?php endforeach; ?>
      </div>

      <!-- Tab : Cours & Notes -->
      <div data-tab-content="courses" data-tab-group="student">
        <?php if (empty($courses)): ?>
          <div style="text-align:center;padding:3rem;color:var(--c-text-muted)">
            <i class="fas fa-book" style="font-size:2rem;opacity:.3;display:block;margin-bottom:1rem"></i>
            Aucun cours inscrit
          </div>
        <?php else: ?>
        <div class="sc-table-wrap">
          <table class="sc-table">
            <thead>
              <tr>
                <th>Code</th>
                <th>Cours</th>
                <th>Crédits</th>
                <th>Sem.</th>
                <th>Professeur</th>
                <th>Devoir</th>
                <th>Partiel</th>
                <th>Final</th>
                <th>Moyenne</th>
                <th>Mention</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($courses as $c):
                $cAvg = $c['average_score'];
                $cColor = $cAvg !== null ? ($cAvg >= 10 ? 'var(--c-success)' : 'var(--c-danger)') : 'var(--c-text-muted)';
              ?>
              <tr>
                <td><code style="font-size:.8rem;background:rgba(11,43,79,.06);padding:2px 6px;border-radius:4px"><?= e($c['code']) ?></code></td>
                <td style="max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($c['title']) ?></td>
                <td style="text-align:center"><?= $c['credits'] ?></td>
                <td style="text-align:center">S<?= $c['semester'] ?></td>
                <td style="font-size:.82rem"><?= e($c['professor_name'] ?? '—') ?></td>
                <td style="text-align:center;font-size:.85rem"><?= format_note($c['assignment_score'] ?? null) ?></td>
                <td style="text-align:center;font-size:.85rem"><?= format_note($c['midterm_score'] ?? null) ?></td>
                <td style="text-align:center;font-size:.85rem"><?= format_note($c['final_score'] ?? null) ?></td>
                <td style="text-align:center;font-weight:700;color:<?= $cColor ?>">
                  <?= $cAvg !== null ? round($cAvg, 2) . '/20' : '—' ?>
                </td>
                <td><?= $c['mention'] ? mention_badge((float)$c['average_score']) : '<span style="color:var(--c-text-muted);font-size:.8rem">—</span>' ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- Tab : Progression -->
      <div data-tab-content="progress" data-tab-group="student" class="hidden">
        <?php if (empty($progress)): ?>
          <div style="text-align:center;padding:3rem;color:var(--c-text-muted)">
            <i class="fas fa-chart-line" style="font-size:2rem;opacity:.3;display:block;margin-bottom:1rem"></i>
            Pas encore de données de progression
          </div>
        <?php else: ?>
          <div class="sc-card" style="margin-bottom:0">
            <div class="sc-card__body">
              <canvas id="progressChart" height="120"></canvas>
            </div>
          </div>
          <script>
          document.addEventListener('DOMContentLoaded', () => {
            const ctx = document.getElementById('progressChart');
            if (!ctx) return;
            new Chart(ctx, {
              type: 'bar',
              data: {
                labels: <?= json_encode(array_column($progress, 'code')) ?>,
                datasets: [{
                  label: 'Note /20',
                  data:  <?= json_encode(array_map(fn($p) => round($p['average_score'], 2), $progress)) ?>,
                  backgroundColor: <?= json_encode(array_map(fn($p) => $p['average_score'] >= 10 ? '#22c55e33' : '#ef444433', $progress)) ?>,
                  borderColor:     <?= json_encode(array_map(fn($p) => $p['average_score'] >= 10 ? '#22c55e' : '#ef4444', $progress)) ?>,
                  borderWidth: 2,
                  borderRadius: 6,
                }]
              },
              options: {
                scales: {
                  y: { min: 0, max: 20, grid: { color: '#f1f5f9' },
                    title: { display: true, text: 'Note /20' }},
                  x: { grid: { display: false } }
                },
                plugins: {
                  legend: { display: false },
                  annotation: {
                    annotations: {
                      line10: { type:'line', yMin:10, yMax:10, borderColor:'#ef4444', borderWidth:1, borderDash:[4,4],
                        label: { content:'Barre 10', enabled:true, position:'end', font:{size:10} }}
                    }
                  }
                }
              }
            });
          });
          </script>
        <?php endif; ?>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Tabs manuels
document.querySelectorAll('[data-tab-trigger]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('[data-tab-trigger]').forEach(b => {
      b.style.background = ''; b.style.color = '';
    });
    btn.style.background = 'var(--c-navy)';
    btn.style.color      = '#fff';

    const group  = btn.dataset.tabGroup;
    const target = btn.dataset.tabTrigger;
    document.querySelectorAll(`[data-tab-content][data-tab-group="${group}"]`).forEach(c => c.classList.add('hidden'));
    document.querySelector(`[data-tab-content="${target}"][data-tab-group="${group}"]`)?.classList.remove('hidden');
  });
});
</script>
