<?php
/**
 * @var array $student
 * @var array $grouped
 * @var array $bulletin
 */
$pageTitle = 'Mes notes';
$avg       = $bulletin['general_avg'];
$mention   = $bulletin['mention'];
$rank      = $bulletin['rank'];
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span>Mes notes</span>
    </div>
    <h1 class="sc-page-title">Mes <span>notes</span></h1>
    <p class="sc-page-subtitle">
      <?= e($student['matricule']) ?> —
      <?= e($student['department'] ?? '') ?>
      <?= $student['level'] ? '· ' . e($student['level']) : '' ?>
    </p>
  </div>
  <a href="<?= url("admin/grades/export/{$student['id']}") ?>"
    class="sc-btn sc-btn--outline" target="_blank">
    <i class="fas fa-file-pdf"></i> Voir le bulletin
  </a>
</div>

<!-- Récapitulatif général -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:var(--space-5);margin-bottom:var(--space-8)">

  <div class="sc-stat" style="border-top:3px solid <?= $avg ? ($avg>=10?'var(--c-success)':'var(--c-danger)') : 'var(--c-border)' ?>">
    <div class="sc-stat__icon sc-stat__icon--<?= $avg ? ($avg>=10?'green':'red') : 'navy' ?>">
      <i class="fas fa-chart-bar"></i>
    </div>
    <div class="sc-stat__value"><?= $avg ? $avg . '/20' : '—' ?></div>
    <div class="sc-stat__label">Moyenne générale</div>
  </div>

  <div class="sc-stat">
    <div class="sc-stat__icon sc-stat__icon--gold"><i class="fas fa-star"></i></div>
    <div class="sc-stat__value" style="font-size:1.2rem"><?= $mention ?? '—' ?></div>
    <div class="sc-stat__label">Mention</div>
  </div>

  <div class="sc-stat">
    <div class="sc-stat__icon sc-stat__icon--blue"><i class="fas fa-award"></i></div>
    <div class="sc-stat__value"><?= $bulletin['validated_credits'] ?? 0 ?></div>
    <div class="sc-stat__label">Crédits validés / <?= $bulletin['total_credits'] ?? 0 ?></div>
  </div>

  <div class="sc-stat">
    <div class="sc-stat__icon sc-stat__icon--navy"><i class="fas fa-trophy"></i></div>
    <div class="sc-stat__value">
      <?= $rank['position'] ? $rank['position'] . '<sup style="font-size:.6em">e</sup>' : '—' ?>
    </div>
    <div class="sc-stat__label">Rang / <?= $rank['total'] ?? '?' ?> étudiants</div>
  </div>

</div>

<!-- Notes par semestre -->
<?php if (empty($grouped)): ?>
  <div style="text-align:center;padding:4rem;background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg)">
    <div style="font-size:3rem;opacity:.3;margin-bottom:1rem">📊</div>
    <h3 style="font-family:var(--font-display);color:var(--c-navy);margin-bottom:.5rem">Aucune note disponible</h3>
    <p style="color:var(--c-text-muted)">Vos notes apparaîtront ici dès que vos professeurs les auront saisies.</p>
  </div>
<?php else: ?>
  <?php foreach ($grouped as $semLabel => $semData): ?>
  <div class="sc-card" style="margin-bottom:var(--space-6)">

    <!-- Header semestre -->
    <div class="sc-card__header">
      <h3 class="sc-card__title">
        <i class="fas fa-layer-group"></i> <?= e($semLabel) ?>
      </h3>
      <div style="display:flex;align-items:center;gap:var(--space-4)">
        <?php if ($semData['avg']): ?>
          <span style="font-size:.9rem;font-weight:700;color:#fff">
            Moy. : <?= $semData['avg'] ?>/20
          </span>
          <?php echo mention_badge((float)$semData['avg']); ?>
        <?php endif; ?>
        <span style="font-size:.75rem;color:rgba(255,255,255,.7)">
          <?= $semData['credits_validated'] ?>/<?= $semData['credits_total'] ?> crédits
        </span>
      </div>
    </div>

    <!-- Table des notes -->
    <div class="sc-table-wrap" style="border-radius:0;border:none;box-shadow:none">
      <table class="sc-table">
        <thead>
          <tr>
            <th>Code</th>
            <th>Matière</th>
            <th style="text-align:center">Crédits</th>
            <th style="text-align:center">Coef.</th>
            <th style="text-align:center">Devoir</th>
            <th style="text-align:center">Partiel</th>
            <th style="text-align:center">Final</th>
            <th style="text-align:center">Bonus</th>
            <th style="text-align:center">Moyenne</th>
            <th style="text-align:center">Mention</th>
            <th>Professeur</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($semData['grades'] as $g):
            $gAvg    = $g['average_score'];
            $gPassed = $gAvg !== null && $gAvg >= 10;
            $gColor  = $gAvg !== null ? ($gPassed ? 'var(--c-success)' : 'var(--c-danger)') : 'var(--c-text-muted)';
          ?>
          <tr style="<?= $gAvg !== null && !$gPassed ? 'background:rgba(239,68,68,.03)' : '' ?>">

            <td>
              <code style="font-size:.78rem;background:rgba(11,43,79,.06);padding:3px 7px;border-radius:4px;font-weight:600">
                <?= e($g['code']) ?>
              </code>
            </td>

            <td>
              <div style="font-weight:500;color:var(--c-text)"><?= e($g['title']) ?></div>
            </td>

            <td style="text-align:center;font-size:.85rem"><?= $g['credits'] ?></td>
            <td style="text-align:center;font-size:.85rem"><?= $g['coefficient'] ?></td>

            <td style="text-align:center">
              <?php if ($g['assignment_score'] !== null): ?>
                <span style="font-size:.85rem"><?= number_format($g['assignment_score'],1) ?></span>
                <span style="font-size:.65rem;color:var(--c-text-muted)">/20</span>
              <?php else: ?>
                <span style="color:var(--c-text-muted)">—</span>
              <?php endif; ?>
            </td>

            <td style="text-align:center">
              <?php if ($g['midterm_score'] !== null): ?>
                <span style="font-size:.85rem"><?= number_format($g['midterm_score'],1) ?></span>
                <span style="font-size:.65rem;color:var(--c-text-muted)">/20</span>
              <?php else: ?>
                <span style="color:var(--c-text-muted)">—</span>
              <?php endif; ?>
            </td>

            <td style="text-align:center">
              <?php if ($g['final_score'] !== null): ?>
                <span style="font-size:.85rem"><?= number_format($g['final_score'],1) ?></span>
                <span style="font-size:.65rem;color:var(--c-text-muted)">/20</span>
              <?php else: ?>
                <span style="color:var(--c-text-muted)">—</span>
              <?php endif; ?>
            </td>

            <td style="text-align:center">
              <?= $g['bonus_score'] ? '<span style="font-size:.82rem;color:var(--c-success)">+' . $g['bonus_score'] . '</span>' : '<span style="color:var(--c-text-muted)">—</span>' ?>
            </td>

            <td style="text-align:center">
              <?php if ($gAvg !== null): ?>
                <div style="display:inline-flex;align-items:center;gap:4px">
                  <span style="font-weight:800;font-size:.95rem;color:<?= $gColor ?>"><?= $gAvg ?></span>
                  <span style="font-size:.68rem;color:var(--c-text-muted)">/20</span>
                </div>
                <!-- Mini barre -->
                <div style="height:3px;background:var(--c-border);border-radius:2px;margin-top:3px;width:50px;margin-inline:auto">
                  <div style="height:100%;width:<?= min(100,$gAvg*5) ?>%;background:<?= $gColor ?>;border-radius:2px"></div>
                </div>
              <?php else: ?>
                <span style="color:var(--c-text-muted);font-size:.85rem">En attente</span>
              <?php endif; ?>
            </td>

            <td style="text-align:center">
              <?php if ($gAvg !== null): ?>
                <?= mention_badge($gAvg) ?>
              <?php else: ?>
                <span class="sc-badge sc-badge--neutral">—</span>
              <?php endif; ?>
            </td>

            <td style="font-size:.8rem;color:var(--c-text-muted)"><?= e($g['professor_name'] ?? '—') ?></td>

          </tr>
          <?php endforeach; ?>
        </tbody>
        <!-- Footer semestre -->
        <tfoot>
          <tr style="background:rgba(11,43,79,.04)">
            <td colspan="2" style="padding:var(--space-3) var(--space-5);font-weight:700;color:var(--c-navy)">
              Moyenne du semestre
            </td>
            <td colspan="6"></td>
            <td style="text-align:center;padding:var(--space-3)">
              <?php if ($semData['avg']): ?>
                <span style="font-weight:800;font-size:1rem;color:<?= $semData['avg']>=10?'var(--c-success)':'var(--c-danger)' ?>">
                  <?= $semData['avg'] ?>/20
                </span>
              <?php else: ?>
                <span style="color:var(--c-text-muted)">—</span>
              <?php endif; ?>
            </td>
            <td style="text-align:center;padding:var(--space-3)">
              <?= $semData['avg'] ? mention_badge((float)$semData['avg']) : '' ?>
            </td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>

    <!-- Footer crédits -->
    <div class="sc-card__footer" style="display:flex;align-items:center;justify-content:space-between">
      <span style="font-size:.8rem;color:var(--c-text-muted)">
        <i class="fas fa-award me-1" style="color:var(--c-gold-dark)"></i>
        Crédits validés : <strong><?= $semData['credits_validated'] ?> / <?= $semData['credits_total'] ?></strong>
      </span>
      <?php if ($semData['credits_validated'] >= $semData['credits_total'] && $semData['credits_total'] > 0): ?>
        <span class="sc-badge sc-badge--success"><i class="fas fa-check me-1"></i>Semestre validé</span>
      <?php elseif ($semData['credits_total'] > 0): ?>
        <span class="sc-badge sc-badge--warning">En cours</span>
      <?php endif; ?>
    </div>

  </div>
  <?php endforeach; ?>
<?php endif; ?>
