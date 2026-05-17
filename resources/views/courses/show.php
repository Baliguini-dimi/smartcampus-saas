<?php
/**
 * @var array $course
 * @var array $students
 * @var array $quizzes
 * @var array $stats
 * @var bool  $isEnrolled
 * @var int   $studentId
 */
$canEdit   = has_any_role(['admin','professor']);
$isAdmin   = has_role('admin');
$typeColors = ['CM'=>'#3b82f6','TD'=>'#22c55e','TP'=>'#f59e0b','Mixte'=>'#7c3aed'];
$tc = $typeColors[$course['type'] ?? 'CM'] ?? '#3b82f6';
$fillPct = $course['capacity'] > 0
    ? min(100, round($course['enrolled_count'] / $course['capacity'] * 100))
    : 0;
?>

<!-- En-tête -->
<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('courses') ?>">Cours</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span><?= e($course['code']) ?></span>
    </div>
    <h1 class="sc-page-title">
      <span><?= e($course['title']) ?></span>
    </h1>
    <div style="display:flex;align-items:center;gap:var(--space-3);margin-top:var(--space-2)">
      <code style="font-size:.8rem;background:<?= $tc ?>15;color:<?= $tc ?>;padding:4px 10px;border-radius:6px;font-weight:700">
        <?= e($course['code']) ?>
      </code>
      <span class="sc-badge sc-badge--navy"><?= e($course['type'] ?? 'CM') ?></span>
      <span class="sc-badge sc-badge--neutral">Semestre <?= $course['semester'] ?></span>
      <?= status_badge($course['status']) ?>
    </div>
  </div>

  <div style="display:flex;gap:var(--space-3)">
    <!-- Bouton inscription étudiant -->
    <?php if (has_role('student') && !$isEnrolled): ?>
      <form method="POST" action="<?= url("courses/{$course['id']}/enroll") ?>">
        <?= csrf_field() ?>
        <button type="submit" class="sc-btn sc-btn--gold">
          <i class="fas fa-user-plus"></i> S'inscrire
        </button>
      </form>
    <?php elseif (has_role('student') && $isEnrolled): ?>
      <span class="sc-btn sc-btn--ghost" style="cursor:default">
        <i class="fas fa-check" style="color:var(--c-success)"></i> Inscrit
      </span>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
      <a href="<?= url("admin/courses/{$course['id']}/edit") ?>" class="sc-btn sc-btn--outline">
        <i class="fas fa-pen"></i> Modifier
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Grille principale -->
<div style="display:grid;grid-template-columns:1fr 320px;gap:var(--space-6)">

  <!-- Colonne principale -->
  <div style="display:flex;flex-direction:column;gap:var(--space-6)">

    <!-- Stats rapides -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:var(--space-4)">
      <?php
      $avg = $stats['avg_grade'];
      $statCards = [
        ['value' => $stats['enrolled'],             'label' => 'Inscrits',     'icon' => 'fa-users',         'color' => '#3b82f6'],
        ['value' => $avg ? $avg . '/20' : '—',      'label' => 'Moyenne',      'icon' => 'fa-chart-bar',     'color' => $avg ? ($avg >= 10 ? '#22c55e' : '#ef4444') : '#94a3b8'],
        ['value' => ($stats['pass_rate'] ?? 0) . '%','label' => 'Taux réussite','icon' => 'fa-graduation-cap','color' => '#f59e0b'],
        ['value' => count($quizzes),                'label' => 'Quiz générés', 'icon' => 'fa-question-circle','color' => '#7c3aed'],
      ];
      foreach ($statCards as $sc):
      ?>
      <div style="background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg);padding:var(--space-5);text-align:center;border-top:3px solid <?= $sc['color'] ?>">
        <i class="fas <?= $sc['icon'] ?>" style="font-size:1.2rem;color:<?= $sc['color'] ?>;margin-bottom:var(--space-2);display:block"></i>
        <div style="font-family:var(--font-display);font-size:1.4rem;font-weight:800;color:var(--c-navy)"><?= $sc['value'] ?></div>
        <div style="font-size:.72rem;color:var(--c-text-muted)"><?= $sc['label'] ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Onglets -->
    <div>
      <div style="display:flex;gap:4px;border-bottom:2px solid var(--c-border);margin-bottom:var(--space-5)">
        <?php foreach ([
          ['id'=>'students','label'=>'Étudiants','icon'=>'fa-users'],
          ['id'=>'content', 'label'=>'Contenu',  'icon'=>'fa-book'],
          ['id'=>'quizzes', 'label'=>'Quiz',      'icon'=>'fa-question-circle'],
          ['id'=>'stats',   'label'=>'Statistiques','icon'=>'fa-chart-pie'],
        ] as $i => $tab): ?>
        <button onclick="switchTab('<?= $tab['id'] ?>', this)"
          id="tab-<?= $tab['id'] ?>"
          style="padding:10px 16px;border:none;border-bottom:2px solid <?= $i===0 ? 'var(--c-navy)' : 'transparent' ?>;
            background:none;cursor:pointer;font-size:.85rem;font-weight:600;
            color:<?= $i===0 ? 'var(--c-navy)' : 'var(--c-text-muted)' ?>;
            margin-bottom:-2px;transition:.15s;display:flex;align-items:center;gap:6px">
          <i class="fas <?= $tab['icon'] ?>"></i> <?= $tab['label'] ?>
        </button>
        <?php endforeach; ?>
      </div>

      <!-- Tab : Étudiants -->
      <div id="panel-students">
        <?php if (empty($students)): ?>
          <div style="text-align:center;padding:3rem;color:var(--c-text-muted)">
            <i class="fas fa-users" style="font-size:2rem;opacity:.3;display:block;margin-bottom:1rem"></i>
            Aucun étudiant inscrit pour l'instant
          </div>
        <?php else: ?>
        <div class="sc-table-wrap">
          <table class="sc-table">
            <thead>
              <tr>
                <th>Étudiant</th>
                <th>Matricule</th>
                <th>Niveau</th>
                <th>Devoir</th>
                <th>Partiel</th>
                <th>Final</th>
                <th>Moyenne</th>
                <th>Mention</th>
                <?php if ($canEdit): ?><th>Actions</th><?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($students as $s):
                $sAvg   = $s['average_score'];
                $sColor = $sAvg !== null ? ($sAvg >= 10 ? 'var(--c-success)' : 'var(--c-danger)') : 'var(--c-text-muted)';
                $initials = strtoupper(substr($s['first_name'],0,1).substr($s['last_name'],0,1));
              ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:var(--space-3)">
                    <?php if (!empty($s['avatar'])): ?>
                      <img src="<?= e($s['avatar']) ?>" class="sc-avatar sc-avatar--sm">
                    <?php else: ?>
                      <div class="sc-avatar-placeholder sc-avatar-placeholder--sm"><?= $initials ?></div>
                    <?php endif; ?>
                    <div>
                      <div style="font-weight:600;font-size:.875rem"><?= e($s['first_name'].' '.$s['last_name']) ?></div>
                      <div style="font-size:.72rem;color:var(--c-text-muted)"><?= e($s['email']) ?></div>
                    </div>
                  </div>
                </td>
                <td><code style="font-size:.78rem"><?= e($s['matricule']) ?></code></td>
                <td><?= e($s['level'] ?? '—') ?></td>
                <td style="text-align:center"><?= format_note($s['assignment_score'] ?? null) ?></td>
                <td style="text-align:center"><?= format_note($s['midterm_score']   ?? null) ?></td>
                <td style="text-align:center"><?= format_note($s['final_score']     ?? null) ?></td>
                <td style="text-align:center;font-weight:700;color:<?= $sColor ?>">
                  <?= $sAvg !== null ? round($sAvg,2).'/20' : '—' ?>
                </td>
                <td><?= $s['mention'] ? mention_badge((float)$sAvg) : '—' ?></td>
                <?php if ($canEdit): ?>
                <td>
                  <a href="<?= url("students/{$s['id']}") ?>" class="sc-btn sc-btn--ghost sc-btn--sm">
                    <i class="fas fa-eye"></i>
                  </a>
                </td>
                <?php endif; ?>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- Tab : Contenu -->
      <div id="panel-content" style="display:none">
        <?php if ($canEdit): ?>
        <div style="display:flex;justify-content:flex-end;margin-bottom:var(--space-4)">
          <button id="generateContentBtn" class="sc-btn sc-btn--primary sc-btn--sm"
            onclick="generateContent(<?= $course['id'] ?>)">
            <i class="fas fa-robot"></i> Générer avec l'IA
          </button>
        </div>
        <?php endif; ?>

        <?php if (!empty($course['description'])): ?>
        <div class="sc-card" style="margin-bottom:var(--space-4)">
          <div class="sc-card__header"><h3 class="sc-card__title"><i class="fas fa-info-circle"></i> Description</h3></div>
          <div class="sc-card__body" id="descriptionBlock">
            <p style="color:var(--c-text-muted);line-height:1.8"><?= nl2br(e($course['description'])) ?></p>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($course['objectives'])): ?>
        <div class="sc-card" style="margin-bottom:var(--space-4)">
          <div class="sc-card__header"><h3 class="sc-card__title"><i class="fas fa-bullseye"></i> Objectifs</h3></div>
          <div class="sc-card__body">
            <ul style="padding-left:1.25rem;color:var(--c-text-muted);line-height:2">
              <?php foreach (explode("\n", $course['objectives']) as $obj): ?>
                <?php if (trim($obj)): ?>
                  <li><?= e(trim($obj)) ?></li>
                <?php endif; ?>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($course['syllabus'])): ?>
        <div class="sc-card">
          <div class="sc-card__header"><h3 class="sc-card__title"><i class="fas fa-list-ol"></i> Plan du cours</h3></div>
          <div class="sc-card__body">
            <?php $items = array_filter(explode("\n", $course['syllabus']), 'trim'); $i = 1; ?>
            <?php foreach ($items as $item): if(!trim($item)) continue; ?>
            <div style="display:flex;align-items:flex-start;gap:var(--space-3);padding:var(--space-3) 0;border-bottom:1px solid var(--c-border-light)">
              <div style="width:28px;height:28px;border-radius:50%;background:var(--grad-navy);display:flex;align-items:center;justify-content:center;color:#fff;font-size:.72rem;font-weight:700;flex-shrink:0">
                <?= $i++ ?>
              </div>
              <div style="padding-top:4px;color:var(--c-text)"><?= e(trim($item)) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <?php if (empty($course['description']) && empty($course['objectives'])): ?>
          <div style="text-align:center;padding:3rem;color:var(--c-text-muted)">
            <i class="fas fa-robot" style="font-size:2rem;opacity:.3;display:block;margin-bottom:1rem"></i>
            <p>Aucun contenu pour l'instant.</p>
            <?php if ($canEdit): ?>
              <p style="font-size:.875rem">Cliquez sur <strong>"Générer avec l'IA"</strong> pour créer automatiquement la description, les objectifs et le plan.</p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Tab : Quiz -->
      <div id="panel-quizzes" style="display:none">
        <?php if ($canEdit): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--space-4)">
          <div style="font-size:.875rem;color:var(--c-text-muted)"><?= count($quizzes) ?> quiz disponible(s)</div>
          <div style="display:flex;gap:var(--space-3);align-items:center">
            <select id="numQuestionsSelect" class="sc-select sc-select--sm" style="width:auto;padding:6px 12px">
              <option value="5">5 questions</option>
              <option value="10">10 questions</option>
              <option value="15">15 questions</option>
            </select>
            <button class="sc-btn sc-btn--primary sc-btn--sm"
              onclick="generateQuiz(<?= $course['id'] ?>)">
              <i class="fas fa-robot"></i> Générer un quiz IA
            </button>
          </div>
        </div>
        <?php endif; ?>

        <?php if (empty($quizzes)): ?>
          <div style="text-align:center;padding:3rem;color:var(--c-text-muted)">
            <i class="fas fa-question-circle" style="font-size:2rem;opacity:.3;display:block;margin-bottom:1rem"></i>
            Aucun quiz pour ce cours
          </div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:var(--space-3)">
          <?php foreach ($quizzes as $q): ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:var(--space-4) var(--space-5);background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-md)">
            <div style="display:flex;align-items:center;gap:var(--space-4)">
              <div style="width:40px;height:40px;border-radius:var(--r-md);background:rgba(124,58,237,.1);display:flex;align-items:center;justify-content:center">
                <i class="fas fa-question-circle" style="color:#7c3aed"></i>
              </div>
              <div>
                <div style="font-weight:600;color:var(--c-navy)"><?= e($q['title']) ?></div>
                <div style="font-size:.75rem;color:var(--c-text-muted)">
                  <?= $q['question_count'] ?> questions · <?= $q['attempt_count'] ?> tentative(s) · créé <?= time_ago($q['created_at']) ?>
                </div>
              </div>
            </div>
            <button class="sc-btn sc-btn--gold sc-btn--sm"
              onclick="startQuiz(<?= $q['id'] ?>)">
              <i class="fas fa-play"></i> Commencer
            </button>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Tab : Stats -->
      <div id="panel-stats" style="display:none">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--space-6)">
          <div class="sc-card">
            <div class="sc-card__header"><h3 class="sc-card__title"><i class="fas fa-chart-pie"></i> Répartition</h3></div>
            <div class="sc-card__body" style="display:flex;align-items:center;gap:var(--space-6)">
              <canvas id="distChart" width="140" height="140"></canvas>
              <div style="flex:1">
                <?php
                $dist = $stats['distribution'];
                $distItems = [
                  ['label'=>'Très Bien (≥16)','value'=>$dist['tres_bien'], 'color'=>'#22c55e'],
                  ['label'=>'Bien (14-16)',    'value'=>$dist['bien'],     'color'=>'#3b82f6'],
                  ['label'=>'Assez Bien (12-14)','value'=>$dist['assez_bien'],'color'=>'#f59e0b'],
                  ['label'=>'Passable (10-12)', 'value'=>$dist['passable'], 'color'=>'#ff7849'],
                  ['label'=>'Insuff. (<10)',    'value'=>$dist['insuff'],  'color'=>'#ef4444'],
                ];
                $totalDist = array_sum(array_column($distItems,'value')) ?: 1;
                foreach ($distItems as $di):
                  $pct = round($di['value']/$totalDist*100);
                ?>
                <div style="margin-bottom:var(--space-2)">
                  <div style="display:flex;justify-content:space-between;font-size:.72rem;margin-bottom:2px">
                    <span style="color:var(--c-text-muted)"><?= $di['label'] ?></span>
                    <span style="font-weight:700;color:var(--c-text)"><?= $di['value'] ?></span>
                  </div>
                  <div style="height:4px;background:var(--c-border);border-radius:var(--r-full)">
                    <div style="height:100%;width:<?= $pct ?>%;background:<?= $di['color'] ?>;border-radius:var(--r-full)"></div>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
          <div class="sc-card">
            <div class="sc-card__header"><h3 class="sc-card__title"><i class="fas fa-info-circle"></i> Résumé</h3></div>
            <div class="sc-card__body">
              <?php $summaryItems = [
                ['label'=>'Note maximale', 'value'=> $stats['max'] ? round($stats['max'],2).'/20' : '—'],
                ['label'=>'Note minimale', 'value'=> $stats['min'] ? round($stats['min'],2).'/20' : '—'],
                ['label'=>'Moyenne classe','value'=> $stats['avg_grade'] ? $stats['avg_grade'].'/20' : '—'],
                ['label'=>'Reçus',         'value'=> $stats['passing'] . ' / ' . $stats['graded']],
                ['label'=>'Taux de réussite','value'=> $stats['pass_rate'] . '%'],
              ]; foreach ($summaryItems as $si): ?>
              <div style="display:flex;justify-content:space-between;align-items:center;padding:var(--space-3) 0;border-bottom:1px solid var(--c-border-light)">
                <span style="font-size:.85rem;color:var(--c-text-muted)"><?= $si['label'] ?></span>
                <span style="font-weight:700;color:var(--c-navy)"><?= $si['value'] ?></span>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Colonne droite : infos -->
  <div style="display:flex;flex-direction:column;gap:var(--space-5)">

    <!-- Carte infos cours -->
    <div class="sc-card">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-info-circle"></i> Informations</h3>
      </div>
      <div class="sc-card__body" style="padding:0">
        <?php $infos = [
          ['icon'=>'fa-building',      'label'=>'Département', 'value'=> $course['department'] ?? '—'],
          ['icon'=>'fa-graduation-cap','label'=>'Niveau',      'value'=> $course['level'] ?? '—'],
          ['icon'=>'fa-star',          'label'=>'Crédits',     'value'=> $course['credits'] . ' crédits'],
          ['icon'=>'fa-balance-scale', 'label'=>'Coefficient', 'value'=> $course['coefficient'] ?? 1],
          ['icon'=>'fa-users',         'label'=>'Capacité',    'value'=> $course['enrolled_count'] . '/' . $course['capacity']],
          ['icon'=>'fa-calendar',      'label'=>'Année',       'value'=> $course['academic_year'] ?? '—'],
        ];
        foreach ($infos as $info): ?>
        <div style="display:flex;align-items:center;gap:var(--space-3);padding:var(--space-4) var(--space-5);border-bottom:1px solid var(--c-border-light)">
          <div style="width:30px;height:30px;border-radius:var(--r-sm);background:rgba(11,43,79,.07);display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i class="fas <?= $info['icon'] ?>" style="font-size:.8rem;color:var(--c-navy-light)"></i>
          </div>
          <div>
            <div style="font-size:.68rem;color:var(--c-text-light);text-transform:uppercase;letter-spacing:.05em"><?= $info['label'] ?></div>
            <div style="font-size:.85rem;font-weight:500;color:var(--c-text)"><?= e($info['value']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
        <!-- Barre capacité -->
        <div style="padding:var(--space-4) var(--space-5)">
          <div style="display:flex;justify-content:space-between;font-size:.72rem;color:var(--c-text-muted);margin-bottom:6px">
            <span>Taux de remplissage</span>
            <span style="font-weight:700"><?= $fillPct ?>%</span>
          </div>
          <div style="height:6px;background:var(--c-border);border-radius:var(--r-full)">
            <div style="height:100%;width:<?= $fillPct ?>%;background:<?= $fillPct>=90 ? 'var(--c-danger)':($fillPct>=70?'var(--c-warning)':'var(--c-success)') ?>;border-radius:var(--r-full)"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Professeur -->
    <?php if ($course['professor_name']): ?>
    <div class="sc-card">
      <div class="sc-card__header">
        <h3 class="sc-card__title"><i class="fas fa-chalkboard-teacher"></i> Professeur</h3>
      </div>
      <div class="sc-card__body" style="text-align:center">
        <?php
        $pInitials = strtoupper(substr($course['prof_first']??'P',0,1).substr($course['prof_last']??'',0,1));
        if (!empty($course['prof_avatar'])): ?>
          <img src="<?= e($course['prof_avatar']) ?>" style="width:60px;height:60px;border-radius:50%;object-fit:cover;margin:0 auto var(--space-3)">
        <?php else: ?>
          <div style="width:60px;height:60px;border-radius:50%;background:var(--grad-navy);display:flex;align-items:center;justify-content:center;margin:0 auto var(--space-3);font-family:var(--font-display);font-weight:700;color:#fff;font-size:1.1rem">
            <?= $pInitials ?>
          </div>
        <?php endif; ?>
        <div style="font-weight:700;color:var(--c-navy)"><?= e($course['prof_first'].' '.$course['prof_last']) ?></div>
        <div style="font-size:.78rem;color:var(--c-text-muted);margin-top:2px"><?= e($course['specialization'] ?? $course['prof_dept'] ?? '') ?></div>
        <?php if (!empty($course['prof_email'])): ?>
          <a href="mailto:<?= e($course['prof_email']) ?>" class="sc-btn sc-btn--ghost sc-btn--sm" style="margin-top:var(--space-4)">
            <i class="fas fa-envelope"></i> Contacter
          </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>
</div>

<!-- Modal Quiz -->
<div class="sc-modal-overlay" id="quizModal">
  <div class="sc-modal" style="max-width:680px">
    <div class="sc-modal__header">
      <div class="sc-modal__title"><i class="fas fa-question-circle"></i> <span id="quizTitle">Quiz</span></div>
      <button class="sc-modal__close" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <div class="sc-modal__body" id="quizBody" style="min-height:200px">
      <div style="text-align:center;padding:2rem;color:var(--c-text-muted)">
        <i class="fas fa-spinner fa-spin" style="font-size:2rem;margin-bottom:1rem;display:block"></i>
        Chargement du quiz...
      </div>
    </div>
    <div class="sc-modal__footer" id="quizFooter" style="display:none">
      <span id="quizProgress" style="font-size:.875rem;color:var(--c-text-muted)"></span>
      <button class="sc-btn sc-btn--primary" id="quizNextBtn" onclick="nextQuestion()">
        Suivant <i class="fas fa-arrow-right"></i>
      </button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// ── Tabs ──────────────────────────────────────────────────────────────────────
const panels = ['students','content','quizzes','stats'];
function switchTab(id, btn) {
  panels.forEach(p => {
    document.getElementById('panel-' + p).style.display = 'none';
    document.getElementById('tab-' + p).style.borderBottomColor = 'transparent';
    document.getElementById('tab-' + p).style.color = 'var(--c-text-muted)';
  });
  document.getElementById('panel-' + id).style.display = '';
  btn.style.borderBottomColor = 'var(--c-navy)';
  btn.style.color = 'var(--c-navy)';

  // Initialiser le graphique stats au premier affichage
  if (id === 'stats' && !window.distChartInit) {
    initDistChart();
    window.distChartInit = true;
  }
}

// ── Graphique distribution ────────────────────────────────────────────────────
function initDistChart() {
  const ctx = document.getElementById('distChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['Très Bien','Bien','Assez Bien','Passable','Insuffisant'],
      datasets: [{
        data:  [<?= $stats['distribution']['tres_bien'] ?>, <?= $stats['distribution']['bien'] ?>, <?= $stats['distribution']['assez_bien'] ?>, <?= $stats['distribution']['passable'] ?>, <?= $stats['distribution']['insuff'] ?>],
        backgroundColor: ['#22c55e','#3b82f6','#f59e0b','#ff7849','#ef4444'],
        borderWidth: 0, hoverOffset: 6
      }]
    },
    options: { cutout:'65%', plugins:{ legend:{ display:false } } }
  });
}

// ── Génération IA ─────────────────────────────────────────────────────────────
async function generateContent(courseId) {
  const btn = document.getElementById('generateContentBtn');
  SC.setLoading(btn, true);
  const res = await SC.post(`/courses/${courseId}/generate-content`);
  SC.setLoading(btn, false);
  if (res.ok && res.data.success) {
    SC.toast('Contenu généré ! Rechargement...', 'success');
    setTimeout(() => location.reload(), 1500);
  } else {
    SC.toast(res.data?.message || 'Erreur IA. Réessayez.', 'error');
  }
}

async function generateQuiz(courseId) {
  const n   = document.getElementById('numQuestionsSelect')?.value || 5;
  const res = await SC.post(`/courses/${courseId}/generate-quiz`, { num_questions: n });
  if (res.ok && res.data.success) {
    SC.toast(`Quiz de ${res.data.data.questions} questions créé !`, 'success');
    setTimeout(() => location.reload(), 1500);
  } else {
    SC.toast(res.data?.message || 'Erreur IA. Réessayez.', 'error');
  }
}

// ── Lecteur de quiz ───────────────────────────────────────────────────────────
let quizData = { questions:[], current:0, answers:{}, quizId:null };

async function startQuiz(quizId) {
  quizData = { questions:[], current:0, answers:{}, quizId };
  document.getElementById('quizModal').classList.add('open');
  document.getElementById('quizFooter').style.display = 'none';

  const res = await SC.get(`/api/quizzes/${quizId}`);
  if (!res.ok) { SC.toast('Impossible de charger le quiz.','error'); return; }

  quizData.questions = res.data.questions || [];
  if (!quizData.questions.length) {
    document.getElementById('quizBody').innerHTML = '<p style="text-align:center;color:var(--c-text-muted);padding:2rem">Ce quiz ne contient aucune question.</p>';
    return;
  }
  renderQuestion();
}

function renderQuestion() {
  const q   = quizData.questions[quizData.current];
  const num = quizData.current + 1;
  const tot = quizData.questions.length;

  document.getElementById('quizProgress').textContent = `Question ${num} / ${tot}`;
  document.getElementById('quizNextBtn').textContent  = num < tot ? 'Suivant →' : 'Terminer';
  document.getElementById('quizFooter').style.display = '';

  const opts = ['a','b','c','d'];
  const labels = [q.option_a, q.option_b, q.option_c, q.option_d];

  document.getElementById('quizBody').innerHTML = `
    <div style="margin-bottom:1.5rem">
      <div style="font-size:.72rem;color:var(--c-text-muted);margin-bottom:.5rem">QUESTION ${num}/${tot}</div>
      <div style="height:4px;background:var(--c-border);border-radius:4px;margin-bottom:1.25rem">
        <div style="height:100%;width:${(num/tot*100).toFixed(0)}%;background:var(--grad-navy);border-radius:4px;transition:.4s"></div>
      </div>
      <p style="font-size:1rem;font-weight:600;color:var(--c-navy);line-height:1.5">${q.question}</p>
    </div>
    <div style="display:flex;flex-direction:column;gap:.75rem">
      ${opts.map((o, i) => `
        <label style="display:flex;align-items:center;gap:.75rem;padding:.875rem 1rem;border:2px solid var(--c-border);border-radius:var(--r-md);cursor:pointer;transition:.15s"
          onmouseover="this.style.borderColor='var(--c-navy)'" onmouseout="if(!this.querySelector('input').checked)this.style.borderColor='var(--c-border)'">
          <input type="radio" name="quiz_answer" value="${o}" style="accent-color:var(--c-navy)"
            onchange="quizData.answers[quizData.questions[quizData.current].id]='${o}';this.closest('label').style.borderColor='var(--c-navy)'">
          <span style="width:28px;height:28px;border-radius:50%;background:rgba(11,43,79,.08);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--c-navy);font-size:.8rem;flex-shrink:0">${o.toUpperCase()}</span>
          <span style="font-size:.9rem;color:var(--c-text)">${labels[i]}</span>
        </label>
      `).join('')}
    </div>
  `;
}

async function nextQuestion() {
  const answered = quizData.answers[quizData.questions[quizData.current].id];
  if (!answered) { SC.toast('Sélectionnez une réponse.','warning'); return; }

  if (quizData.current < quizData.questions.length - 1) {
    quizData.current++;
    renderQuestion();
  } else {
    // Soumettre
    const res = await SC.post(`/api/quizzes/${quizData.quizId}/submit`, { answers: quizData.answers });
    if (res.ok) {
      const d = res.data;
      document.getElementById('quizBody').innerHTML = `
        <div style="text-align:center;padding:2rem">
          <div style="font-size:4rem;margin-bottom:1rem">${d.passed ? '🎉' : '📚'}</div>
          <h3 style="font-family:var(--font-display);font-size:1.5rem;color:var(--c-navy);margin-bottom:.5rem">
            ${d.passed ? 'Félicitations !' : 'Continuez vos efforts'}
          </h3>
          <div style="font-size:2.5rem;font-weight:800;color:${d.passed?'var(--c-success)':'var(--c-danger)'};margin:1rem 0">
            ${d.score} / ${d.total}
          </div>
          <div style="font-size:1rem;color:var(--c-text-muted)">${d.percentage}% de bonnes réponses</div>
          ${d.passed ? '<div style="margin-top:.75rem;color:var(--c-gold-dark);font-weight:600">+XP gagnés !</div>' : ''}
        </div>
      `;
      document.getElementById('quizFooter').innerHTML = `
        <button class="sc-btn sc-btn--ghost" data-modal-close>Fermer</button>
      `;
    }
  }
}
</script>
