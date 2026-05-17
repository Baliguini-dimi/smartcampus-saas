<?php
/**
 * @var array  $stats
 * @var array  $announcements
 * @var array  $dist
 * @var int    $userXP
 * @var int    $userLevel
 * @var int    $xpForNext
 * @var int    $xpPct
 * @var array  $recentActivity
 * @var string $role
 */
$user      = auth();
$firstName = e($user['first_name'] ?? '');
$hour      = (int) date('H');
$greeting  = match(true) {
    $hour < 12 => 'Bonjour',
    $hour < 18 => 'Bon après-midi',
    default    => 'Bonsoir',
};
$pageTitle = 'Tableau de bord';
?>

<!-- ═══ EN-TÊTE ════════════════════════════════════════════════════ -->
<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <i class="fas fa-home"></i>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Tableau de bord</span>
    </div>
    <h1 class="sc-page-title">
      <?= $greeting ?>, <span><?= $firstName ?></span> 👋
    </h1>
    <p class="sc-page-subtitle">
      <?= e(date('l d F Y')) ?> —
      <?php if (has_role('student')): ?>
        Voici un résumé de votre progression académique.
      <?php elseif (has_role('professor')): ?>
        Voici l'état de vos cours et de vos étudiants.
      <?php else: ?>
        Vue d'ensemble de votre établissement.
      <?php endif; ?>
    </p>
  </div>

  <!-- Barre XP -->
  <div style="background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg);padding:var(--space-4) var(--space-5);min-width:220px;box-shadow:var(--shadow-xs)">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:var(--space-2)">
      <span style="font-size:.75rem;font-weight:700;color:var(--c-gold-dark)">
        <i class="fas fa-star me-1"></i>Niveau <?= $userLevel ?>
      </span>
      <span style="font-size:.72rem;color:var(--c-text-muted)"><?= number_format($userXP) ?> XP</span>
    </div>
    <div class="sc-xp-bar">
      <div class="sc-xp-bar__fill" style="width:<?= $xpPct ?>%"></div>
    </div>
    <div style="font-size:.7rem;color:var(--c-text-light);margin-top:4px;text-align:right">
      <?= $xpPct ?>% vers le niveau <?= $userLevel + 1 ?>
    </div>
  </div>
</div>

<!-- ═══ CARTES STATISTIQUES ════════════════════════════════════════ -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:var(--space-5);margin-bottom:var(--space-8)">

  <?php if (has_any_role(['admin', 'super_admin'])): ?>

    <div class="sc-stat">
      <span class="sc-stat__trend sc-stat__trend--up">↑ actif</span>
      <div class="sc-stat__icon sc-stat__icon--navy"><i class="fas fa-user-graduate"></i></div>
      <div class="sc-stat__value"><?= number_format($stats['students'] ?? 0) ?></div>
      <div class="sc-stat__label">Étudiants inscrits</div>
    </div>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--blue"><i class="fas fa-chalkboard-teacher"></i></div>
      <div class="sc-stat__value"><?= number_format($stats['professors'] ?? 0) ?></div>
      <div class="sc-stat__label">Professeurs</div>
    </div>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--gold"><i class="fas fa-book-open"></i></div>
      <div class="sc-stat__value"><?= number_format($stats['courses'] ?? 0) ?></div>
      <div class="sc-stat__label">Cours actifs</div>
    </div>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--green"><i class="fas fa-chart-line"></i></div>
      <div class="sc-stat__value"><?= $stats['avg_grade'] ?? '—' ?>/20</div>
      <div class="sc-stat__label">Moyenne générale</div>
    </div>

  <?php elseif (has_role('professor')): ?>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--navy"><i class="fas fa-book-open"></i></div>
      <div class="sc-stat__value"><?= $stats['my_courses'] ?? 0 ?></div>
      <div class="sc-stat__label">Mes cours</div>
    </div>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--blue"><i class="fas fa-users"></i></div>
      <div class="sc-stat__value"><?= $stats['my_students'] ?? 0 ?></div>
      <div class="sc-stat__label">Mes étudiants</div>
    </div>

    <div class="sc-stat">
      <?php $pending = $stats['pending_grades'] ?? 0; ?>
      <?php if ($pending > 0): ?>
        <span class="sc-stat__trend sc-stat__trend--down"><?= $pending ?> en attente</span>
      <?php endif; ?>
      <div class="sc-stat__icon sc-stat__icon--gold"><i class="fas fa-pen-to-square"></i></div>
      <div class="sc-stat__value"><?= $pending ?></div>
      <div class="sc-stat__label">Notes à saisir</div>
    </div>

  <?php else: // student ?>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--navy"><i class="fas fa-book-open"></i></div>
      <div class="sc-stat__value"><?= $stats['my_courses'] ?? 0 ?></div>
      <div class="sc-stat__label">Cours suivis</div>
    </div>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--green"><i class="fas fa-chart-bar"></i></div>
      <div class="sc-stat__value"><?= $stats['my_avg'] ?? '—' ?>/20</div>
      <div class="sc-stat__label">Ma moyenne</div>
    </div>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--gold"><i class="fas fa-star"></i></div>
      <div class="sc-stat__value"><?= number_format($userXP) ?></div>
      <div class="sc-stat__label">Points XP</div>
    </div>

    <div class="sc-stat">
      <div class="sc-stat__icon sc-stat__icon--blue"><i class="fas fa-fire"></i></div>
      <div class="sc-stat__value"><?= $user['streak_days'] ?? 0 ?></div>
      <div class="sc-stat__label">Jours consécutifs 🔥</div>
    </div>

  <?php endif; ?>

</div>

<!-- ═══ CONTENU PRINCIPAL (2 colonnes) ════════════════════════════ -->
<div style="display:grid;grid-template-columns:1fr 360px;gap:var(--space-6)">

  <!-- Colonne gauche -->
  <div style="display:flex;flex-direction:column;gap:var(--space-6)">

    <!-- Graphique notes (admin/prof) -->
    <?php if (has_any_role(['admin', 'professor'])): ?>
    <div class="sc-card">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-chart-pie"></i> Répartition des notes</h3>
        <span class="sc-badge sc-badge--navy" style="font-size:.7rem">Ce semestre</span>
      </div>
      <div class="sc-card__body" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-6);align-items:center">
        <canvas id="gradeDistChart" height="200"></canvas>
        <div style="display:flex;flex-direction:column;gap:var(--space-3)">
          <?php
          $mentions = [
            ['label' => 'Très Bien (≥16)', 'value' => $dist['tres_bien'] ?? 0, 'color' => '#22c55e'],
            ['label' => 'Bien (14-16)',    'value' => $dist['bien']      ?? 0, 'color' => '#3b82f6'],
            ['label' => 'Assez Bien (12-14)', 'value' => $dist['assez_bien'] ?? 0, 'color' => '#f59e0b'],
            ['label' => 'Passable (10-12)', 'value' => $dist['passable'] ?? 0, 'color' => '#ff7849'],
            ['label' => 'Insuffisant (<10)', 'value' => $dist['insuff']  ?? 0, 'color' => '#ef4444'],
          ];
          $total = array_sum(array_column($mentions, 'value')) ?: 1;
          foreach ($mentions as $m):
            $pct = round($m['value'] / $total * 100);
          ?>
          <div>
            <div style="display:flex;justify-content:space-between;font-size:.78rem;margin-bottom:3px">
              <span style="color:var(--c-text-muted)"><?= $m['label'] ?></span>
              <span style="font-weight:700;color:var(--c-text)"><?= $m['value'] ?></span>
            </div>
            <div style="height:5px;background:var(--c-border);border-radius:var(--r-full)">
              <div style="height:100%;width:<?= $pct ?>%;background:<?= $m['color'] ?>;border-radius:var(--r-full);transition:.8s"></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Activité récente -->
    <div class="sc-card">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-history"></i> Activité récente</h3>
      </div>
      <div class="sc-card__body" style="padding:0">
        <?php if (empty($recentActivity)): ?>
          <div style="padding:var(--space-8);text-align:center;color:var(--c-text-muted)">
            <i class="fas fa-clock" style="font-size:2rem;opacity:.3;margin-bottom:var(--space-3);display:block"></i>
            Aucune activité récente
          </div>
        <?php else: ?>
          <?php
          $actionIcons = [
            'login'          => ['fa-sign-in-alt',  '#22c55e'],
            'logout'         => ['fa-sign-out-alt', '#94a3b8'],
            'grade.created'  => ['fa-pen',          '#3b82f6'],
            'register'       => ['fa-user-plus',    '#f59e0b'],
            'forgot_password'=> ['fa-key',          '#ef4444'],
          ];
          foreach ($recentActivity as $act):
            [$icon, $color] = $actionIcons[$act['action']] ?? ['fa-circle', '#94a3b8'];
          ?>
          <div style="display:flex;align-items:center;gap:var(--space-4);padding:var(--space-4) var(--space-6);border-bottom:1px solid var(--c-border-light)">
            <div style="width:34px;height:34px;border-radius:var(--r-full);background:<?= $color ?>1a;display:flex;align-items:center;justify-content:center;flex-shrink:0">
              <i class="fas <?= $icon ?>" style="color:<?= $color ?>;font-size:.85rem"></i>
            </div>
            <div style="flex:1;min-width:0">
              <div style="font-size:.85rem;font-weight:500;color:var(--c-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                <?= e($act['description']) ?>
              </div>
              <div style="font-size:.72rem;color:var(--c-text-muted)">
                <?= time_ago($act['created_at']) ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

  </div>

  <!-- Colonne droite -->
  <div style="display:flex;flex-direction:column;gap:var(--space-6)">

    <!-- Annonces -->
    <div class="sc-card">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-bullhorn"></i> Annonces</h3>
        <a href="<?= url('announcements') ?>" style="font-size:.78rem;color:var(--c-navy-light)">
          Voir tout →
        </a>
      </div>
      <div class="sc-card__body" style="padding:0">
        <?php if (empty($announcements)): ?>
          <div style="padding:var(--space-6);text-align:center;color:var(--c-text-muted);font-size:.875rem">
            <i class="fas fa-bullhorn" style="display:block;font-size:1.5rem;opacity:.3;margin-bottom:var(--space-3)"></i>
            Aucune annonce pour le moment
          </div>
        <?php else: ?>
          <?php
          $prioColors = ['urgent'=>'#ef4444','high'=>'#f59e0b','medium'=>'#3b82f6','low'=>'#22c55e'];
          foreach ($announcements as $ann):
            $pc = $prioColors[$ann['priority']] ?? '#94a3b8';
          ?>
          <div style="padding:var(--space-4) var(--space-5);border-bottom:1px solid var(--c-border-light);position:relative;padding-left:calc(var(--space-5) + 4px)">
            <div style="position:absolute;left:0;top:0;bottom:0;width:4px;background:<?= $pc ?>;border-radius:0 var(--r-sm) var(--r-sm) 0"></div>
            <div style="font-size:.85rem;font-weight:600;color:var(--c-text);margin-bottom:3px">
              <?= e(str_limit($ann['title'], 45)) ?>
            </div>
            <div style="font-size:.78rem;color:var(--c-text-muted);line-height:1.4">
              <?= e(str_limit($ann['content'], 80)) ?>
            </div>
            <div style="font-size:.7rem;color:var(--c-text-light);margin-top:4px">
              <?= time_ago($ann['created_at']) ?> · <?= e($ann['first_name']) ?>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Actions rapides -->
    <div class="sc-card">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-bolt"></i> Actions rapides</h3>
      </div>
      <div class="sc-card__body" style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-3)">
        <?php
        $actions = [];
        if (has_any_role(['admin','professor'])) {
          $actions[] = ['url' => url('grades'),   'icon' => 'fa-pen',          'label' => 'Saisir notes',   'color' => '#3b82f6'];
          $actions[] = ['url' => url('courses'),  'icon' => 'fa-book-open',    'label' => 'Mes cours',      'color' => '#0b2b4f'];
        }
        if (has_role('admin')) {
          $actions[] = ['url' => url('students'), 'icon' => 'fa-user-plus',    'label' => 'Ajouter étudiant','color' => '#22c55e'];
          $actions[] = ['url' => url('admin/schedules'), 'icon' => 'fa-calendar-alt', 'label' => 'Emploi du temps','color' => '#f59e0b'];
        }
        if (has_role('student')) {
          $actions[] = ['url' => url('grades'),    'icon' => 'fa-chart-bar',   'label' => 'Mes notes',      'color' => '#3b82f6'];
          $actions[] = ['url' => url('courses'),   'icon' => 'fa-book-open',   'label' => 'Mes cours',      'color' => '#0b2b4f'];
          $actions[] = ['url' => url('ai'),        'icon' => 'fa-robot',       'label' => 'Assistant IA',   'color' => '#7c3aed'];
          $actions[] = ['url' => url('leaderboard'),'icon' => 'fa-trophy',     'label' => 'Classement',     'color' => '#f59e0b'];
        }
        $actions[] = ['url' => url('messages'),  'icon' => 'fa-envelope',   'label' => 'Messages',       'color' => '#ef4444'];
        $actions[] = ['url' => url('ai'),        'icon' => 'fa-robot',      'label' => 'Assistant IA',   'color' => '#7c3aed'];
        foreach (array_slice($actions, 0, 6) as $a):
        ?>
        <a href="<?= $a['url'] ?>"
          style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:var(--space-2);padding:var(--space-4);border:1px solid var(--c-border);border-radius:var(--r-md);text-decoration:none;transition:all .15s;text-align:center"
          onmouseover="this.style.borderColor='<?= $a['color'] ?>';this.style.background='<?= $a['color'] ?>0d'"
          onmouseout="this.style.borderColor='var(--c-border)';this.style.background='transparent'">
          <div style="width:38px;height:38px;border-radius:var(--r-md);background:<?= $a['color'] ?>1a;display:flex;align-items:center;justify-content:center">
            <i class="fas <?= $a['icon'] ?>" style="color:<?= $a['color'] ?>;font-size:1rem"></i>
          </div>
          <span style="font-size:.75rem;font-weight:600;color:var(--c-text)"><?= $a['label'] ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

  </div>
</div>

<!-- Scripts graphiques -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {

  const ctx = document.getElementById('gradeDistChart');
  if (!ctx) return;

  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['Très Bien', 'Bien', 'Assez Bien', 'Passable', 'Insuffisant'],
      datasets: [{
        data: [
          <?= $dist['tres_bien']  ?? 0 ?>,
          <?= $dist['bien']       ?? 0 ?>,
          <?= $dist['assez_bien'] ?? 0 ?>,
          <?= $dist['passable']   ?? 0 ?>,
          <?= $dist['insuff']     ?? 0 ?>
        ],
        backgroundColor: ['#22c55e','#3b82f6','#f59e0b','#ff7849','#ef4444'],
        borderWidth: 0,
        hoverOffset: 6,
      }]
    },
    options: {
      cutout: '72%',
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: ctx => ` ${ctx.label} : ${ctx.raw} étudiant(s)`
          }
        }
      },
      animation: { animateScale: true, duration: 900 }
    }
  });
});
</script>
