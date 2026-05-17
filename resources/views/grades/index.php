<?php
/**
 * @var array  $courses
 * @var int    $courseId
 * @var array|null $course
 * @var array  $gradeData
 */
$pageTitle = 'Gestion des Notes';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Notes</span>
    </div>
    <h1 class="sc-page-title">Gestion des <span>Notes</span></h1>
  </div>
</div>

<!-- Sélection du cours -->
<div class="sc-card" style="margin-bottom:var(--space-6)">
  <div class="sc-card__header">
    <h3 class="sc-card__title"><i class="fas fa-book-open"></i> Sélectionner un cours</h3>
  </div>
  <div class="sc-card__body">
    <form method="GET" action="<?= url('grades') ?>">
      <div style="display:grid;grid-template-columns:1fr auto;gap:var(--space-4);align-items:end">
        <div>
          <label class="sc-label">Cours</label>
          <select name="course_id" class="sc-select" onchange="this.form.submit()">
            <option value="">— Sélectionner un cours —</option>
            <?php
            $currentSem = null;
            foreach ($courses as $c):
              if ($c['semester'] !== $currentSem):
                if ($currentSem !== null) echo '</optgroup>';
                echo '<optgroup label="Semestre ' . $c['semester'] . '">';
                $currentSem = $c['semester'];
              endif;
            ?>
              <option value="<?= $c['id'] ?>"
                <?= $courseId == $c['id'] ? 'selected' : '' ?>>
                <?= e($c['code'] . ' — ' . $c['title']) ?>
                (<?= $c['enrolled_count'] ?? 0 ?> étudiants)
              </option>
            <?php endforeach; ?>
            <?php if ($currentSem !== null) echo '</optgroup>'; ?>
          </select>
        </div>
        <?php if ($courseId): ?>
        <div>
          <a href="<?= url("grades/course/$courseId") ?>" class="sc-btn sc-btn--primary">
            <i class="fas fa-pen"></i> Saisir les notes
          </a>
        </div>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php if ($courseId && $course): ?>

  <!-- Résumé du cours sélectionné -->
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:var(--space-5);margin-bottom:var(--space-6)">
    <?php
    $enrolled = $course['enrolled_count'] ?? 0;
    $graded   = count(array_filter($gradeData, fn($g) => $g['average_score'] !== null));
    $avgAll   = $graded > 0
        ? round(array_sum(array_column(array_filter($gradeData, fn($g)=>$g['average_score']!==null), 'average_score')) / $graded, 2)
        : null;
    $passing  = count(array_filter($gradeData, fn($g) => ($g['average_score'] ?? 0) >= 10));

    $summaryItems = [
      ['val'=> $enrolled, 'lbl'=>'Inscrits',      'icon'=>'fa-users',         'color'=>'#3b82f6'],
      ['val'=> $graded,   'lbl'=>'Notés',          'icon'=>'fa-pen',           'color'=>'#f59e0b'],
      ['val'=> $avgAll ? $avgAll.'/20':'—', 'lbl'=>'Moyenne classe', 'icon'=>'fa-chart-bar','color'=>'#0b2b4f'],
      ['val'=> $passing.'/'.($graded?:1), 'lbl'=>'Reçus',         'icon'=>'fa-check-circle','color'=>'#22c55e'],
    ];
    foreach ($summaryItems as $si):
    ?>
    <div style="background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg);padding:var(--space-5);text-align:center">
      <i class="fas <?= $si['icon'] ?>" style="color:<?= $si['color'] ?>;font-size:1.2rem;margin-bottom:8px;display:block"></i>
      <div style="font-family:var(--font-display);font-size:1.3rem;font-weight:800;color:var(--c-navy)"><?= $si['val'] ?></div>
      <div style="font-size:.72rem;color:var(--c-text-muted)"><?= $si['lbl'] ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Aperçu des notes -->
  <div class="sc-card">
    <div class="sc-card__header">
      <h3 class="sc-card__title">
        <i class="fas fa-table"></i>
        <?= e($course['code'] . ' — ' . $course['title']) ?>
      </h3>
      <a href="<?= url("grades/course/$courseId") ?>" class="sc-btn sc-btn--primary sc-btn--sm">
        <i class="fas fa-pen"></i> Saisir / Modifier les notes
      </a>
    </div>

    <?php if (empty($gradeData)): ?>
      <div style="padding:3rem;text-align:center;color:var(--c-text-muted)">
        <i class="fas fa-users" style="font-size:2rem;opacity:.3;display:block;margin-bottom:1rem"></i>
        Aucun étudiant inscrit à ce cours.
      </div>
    <?php else: ?>
    <div class="sc-table-wrap" style="border:none;border-radius:0;box-shadow:none">
      <table class="sc-table">
        <thead>
          <tr>
            <th>Étudiant</th>
            <th>Matricule</th>
            <th style="text-align:center">Devoir</th>
            <th style="text-align:center">Partiel</th>
            <th style="text-align:center">Final</th>
            <th style="text-align:center">Moyenne</th>
            <th style="text-align:center">Mention</th>
            <th style="text-align:center">Statut</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($gradeData as $row):
            $avg     = $row['average_score'];
            $passed  = $avg !== null && $avg >= 10;
            $color   = $avg !== null ? ($passed ? 'var(--c-success)' : 'var(--c-danger)') : 'var(--c-text-muted)';
            $initials = strtoupper(substr($row['first_name'],0,1).substr($row['last_name'],0,1));
          ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:var(--space-3)">
                <?php if (!empty($row['avatar'])): ?>
                  <img src="<?= e($row['avatar']) ?>" class="sc-avatar sc-avatar--sm">
                <?php else: ?>
                  <div class="sc-avatar-placeholder sc-avatar-placeholder--sm"><?= $initials ?></div>
                <?php endif; ?>
                <div>
                  <div style="font-weight:600;font-size:.875rem"><?= e($row['first_name'].' '.$row['last_name']) ?></div>
                  <div style="font-size:.72rem;color:var(--c-text-muted)"><?= e($row['email']) ?></div>
                </div>
              </div>
            </td>
            <td><code style="font-size:.78rem"><?= e($row['matricule']) ?></code></td>
            <td style="text-align:center;font-size:.85rem"><?= format_note($row['assignment_score'] ?? null) ?></td>
            <td style="text-align:center;font-size:.85rem"><?= format_note($row['midterm_score']    ?? null) ?></td>
            <td style="text-align:center;font-size:.85rem"><?= format_note($row['final_score']      ?? null) ?></td>
            <td style="text-align:center;font-weight:800;color:<?= $color ?>">
              <?= $avg !== null ? number_format($avg,2).'/20' : '<span style="color:var(--c-text-muted)">—</span>' ?>
            </td>
            <td style="text-align:center">
              <?= $avg !== null ? mention_badge($avg) : '<span style="color:var(--c-text-muted);font-size:.8rem">En attente</span>' ?>
            </td>
            <td style="text-align:center">
              <?php if ($row['is_validated'] ?? false): ?>
                <span class="sc-badge sc-badge--success"><i class="fas fa-lock me-1"></i>Validé</span>
              <?php elseif ($avg !== null): ?>
                <span class="sc-badge sc-badge--warning">Saisi</span>
              <?php else: ?>
                <span class="sc-badge sc-badge--neutral">En attente</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

<?php elseif (empty($courseId)): ?>

  <!-- État vide : aucun cours sélectionné -->
  <div style="text-align:center;padding:4rem 2rem;background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg)">
    <div style="font-size:3rem;opacity:.3;margin-bottom:1rem">📊</div>
    <h3 style="font-family:var(--font-display);color:var(--c-navy);margin-bottom:.5rem">
      Sélectionnez un cours
    </h3>
    <p style="color:var(--c-text-muted);font-size:.9rem">
      Choisissez un cours dans la liste ci-dessus pour voir et saisir les notes.
    </p>
  </div>

<?php endif; ?>
