<?php
/**
 * @var array $bulletin
 * @var array $tenant
 */
$student  = $bulletin['student'];
$semesters = $bulletin['semesters'];
$avg      = $bulletin['general_avg'];
$mention  = $bulletin['mention'];
$rank     = $bulletin['rank'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bulletin — <?= e($student['first_name'] . ' ' . $student['last_name']) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
  <style>
    @media print {
      .no-print { display: none !important; }
      body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      @page { margin: 1.5cm; size: A4; }
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'DM Sans', sans-serif; color: #1e293b; background: #f4f6fb; font-size: 13px; }

    .bulletin-page {
      max-width: 800px;
      margin: 2rem auto;
      background: #fff;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 8px 40px rgba(0,0,0,.12);
    }

    /* En-tête */
    .bulletin-header {
      background: linear-gradient(135deg, #0b2b4f, #1a4a7a);
      color: #fff;
      padding: 2rem 2.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1.5rem;
    }
    .bulletin-logo { display: flex; align-items: center; gap: 12px; }
    .bulletin-logo-icon {
      width: 52px; height: 52px;
      background: linear-gradient(135deg, #ffb347, #e8960a);
      border-radius: 10px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.5rem;
    }
    .bulletin-school-name { font-family: 'Syne', sans-serif; font-size: 1.25rem; font-weight: 700; }
    .bulletin-school-sub  { font-size: .75rem; opacity: .75; margin-top: 2px; }
    .bulletin-title { text-align: center; }
    .bulletin-title h1 { font-family: 'Syne', sans-serif; font-size: 1.4rem; font-weight: 800; letter-spacing: .05em; }
    .bulletin-title p  { font-size: .8rem; opacity: .75; margin-top: 4px; }
    .bulletin-year { text-align: right; font-size: .82rem; opacity: .8; }

    /* Infos étudiant */
    .student-info {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 0;
      border-bottom: 2px solid #e2e8f0;
    }
    .student-info-item {
      padding: 1rem 1.5rem;
      border-right: 1px solid #e2e8f0;
    }
    .student-info-item:last-child { border-right: none; }
    .student-info-label { font-size: .68rem; text-transform: uppercase; letter-spacing: .08em; color: #94a3b8; margin-bottom: 3px; }
    .student-info-value { font-weight: 700; color: #0b2b4f; font-size: .9rem; }

    /* Semestres */
    .semester-block { padding: 1.5rem 2rem; border-bottom: 1px solid #f1f5f9; }
    .semester-title {
      font-family: 'Syne', sans-serif;
      font-size: .95rem;
      font-weight: 700;
      color: #0b2b4f;
      margin-bottom: 1rem;
      padding-bottom: .5rem;
      border-bottom: 2px solid #0b2b4f;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    /* Table notes */
    .grade-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
    .grade-table th {
      background: #0b2b4f;
      color: #fff;
      padding: 8px 10px;
      font-weight: 600;
      font-size: .72rem;
      text-transform: uppercase;
      letter-spacing: .04em;
    }
    .grade-table td {
      padding: 7px 10px;
      border-bottom: 1px solid #f1f5f9;
    }
    .grade-table tbody tr:last-child td { border-bottom: none; }
    .grade-table tbody tr:hover { background: rgba(11,43,79,.02); }
    .grade-table tfoot td {
      background: rgba(11,43,79,.05);
      font-weight: 700;
      padding: 9px 10px;
      border-top: 2px solid #e2e8f0;
    }
    .text-center { text-align: center; }
    .text-right  { text-align: right; }

    /* Badges mention */
    .mention-badge {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 20px;
      font-size: .72rem;
      font-weight: 700;
    }
    .mention-tb  { background: #dcfce7; color: #166534; }
    .mention-b   { background: #dbeafe; color: #1e40af; }
    .mention-ab  { background: #fef3c7; color: #92400e; }
    .mention-p   { background: #ffedd5; color: #9a3412; }
    .mention-ins { background: #fee2e2; color: #991b1b; }

    /* Récapitulatif final */
    .bulletin-footer {
      background: linear-gradient(135deg, #0b2b4f, #1a4a7a);
      color: #fff;
      padding: 1.5rem 2.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 1rem;
    }
    .footer-stat { text-align: center; }
    .footer-stat-value { font-family: 'Syne', sans-serif; font-size: 1.6rem; font-weight: 800; color: #ffb347; }
    .footer-stat-label { font-size: .72rem; opacity: .75; margin-top: 2px; }

    /* Signatures */
    .signatures {
      display: grid;
      grid-template-columns: repeat(3,1fr);
      gap: 2rem;
      padding: 2rem 2.5rem;
      border-top: 1px solid #e2e8f0;
    }
    .sig-box { text-align: center; }
    .sig-line { height: 40px; border-bottom: 1px solid #cbd5e1; margin-bottom: .5rem; }
    .sig-label { font-size: .72rem; color: #64748b; text-transform: uppercase; letter-spacing: .06em; }

    /* Bouton impression */
    .print-bar {
      text-align: center;
      padding: 1rem;
      background: #f8faff;
      border-top: 1px solid #e2e8f0;
    }
  </style>
</head>
<body>

<!-- Barre impression -->
<div class="no-print" style="background:#0b2b4f;padding:.75rem 2rem;display:flex;align-items:center;justify-content:space-between">
  <a href="<?= url("students/{$student['id']}") ?>"
    style="color:rgba(255,255,255,.8);text-decoration:none;font-size:.875rem">
    ← Retour au profil
  </a>
  <div style="display:flex;gap:1rem">
    <button onclick="window.print()"
      style="background:#ffb347;color:#0b2b4f;border:none;padding:8px 20px;border-radius:8px;font-weight:700;cursor:pointer">
      🖨️ Imprimer / PDF
    </button>
  </div>
</div>

<!-- Bulletin -->
<div class="bulletin-page">

  <!-- En-tête -->
  <div class="bulletin-header">
    <div class="bulletin-logo">
      <div class="bulletin-logo-icon">🎓</div>
      <div>
        <div class="bulletin-school-name"><?= e($tenant['name'] ?? 'SmartCampus') ?></div>
        <div class="bulletin-school-sub"><?= e($tenant['city'] ?? '') ?>, <?= e($tenant['country'] ?? '') ?></div>
      </div>
    </div>
    <div class="bulletin-title">
      <h1>BULLETIN DE NOTES</h1>
      <p>Document officiel — <?= date('Y') ?></p>
    </div>
    <div class="bulletin-year">
      <div style="font-weight:700">Année <?= e($student['academic_year'] ?? date('Y').'-'.(date('Y')+1)) ?></div>
      <div style="opacity:.7;margin-top:4px">Généré le <?= $bulletin['generated_at'] ?></div>
    </div>
  </div>

  <!-- Infos étudiant -->
  <div class="student-info">
    <div class="student-info-item">
      <div class="student-info-label">Étudiant(e)</div>
      <div class="student-info-value"><?= e($student['first_name'] . ' ' . $student['last_name']) ?></div>
    </div>
    <div class="student-info-item">
      <div class="student-info-label">Matricule</div>
      <div class="student-info-value"><?= e($student['matricule']) ?></div>
    </div>
    <div class="student-info-item">
      <div class="student-info-label">Filière / Niveau</div>
      <div class="student-info-value">
        <?= e(($student['field_of_study'] ?? $student['department'] ?? '') . ' · ' . ($student['level'] ?? '')) ?>
      </div>
    </div>
  </div>

  <!-- Notes par semestre -->
  <?php foreach ($semesters as $semLabel => $semData): ?>
  <div class="semester-block">
    <div class="semester-title">
      <span><?= e($semLabel) ?></span>
      <span style="font-size:.82rem;opacity:.7">
        Crédits validés : <?= $semData['credits_validated'] ?>/<?= $semData['credits_total'] ?>
      </span>
    </div>

    <table class="grade-table">
      <thead>
        <tr>
          <th>Code</th>
          <th>Matière</th>
          <th class="text-center">Cred.</th>
          <th class="text-center">Coef.</th>
          <th class="text-center">Devoir</th>
          <th class="text-center">Partiel</th>
          <th class="text-center">Final</th>
          <th class="text-center">Moyenne</th>
          <th class="text-center">Mention</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($semData['grades'] as $g):
          $gAvg    = $g['average_score'];
          $passed  = $gAvg !== null && $gAvg >= 10;
          $mentClass = match(true) {
            $gAvg >= 16 => 'mention-tb',
            $gAvg >= 14 => 'mention-b',
            $gAvg >= 12 => 'mention-ab',
            $gAvg >= 10 => 'mention-p',
            default     => 'mention-ins'
          };
        ?>
        <tr>
          <td><strong><?= e($g['code']) ?></strong></td>
          <td><?= e($g['title']) ?></td>
          <td class="text-center"><?= $g['credits'] ?></td>
          <td class="text-center"><?= $g['coefficient'] ?></td>
          <td class="text-center"><?= $g['assignment_score'] !== null ? number_format($g['assignment_score'],2) : '—' ?></td>
          <td class="text-center"><?= $g['midterm_score']    !== null ? number_format($g['midterm_score'],   2) : '—' ?></td>
          <td class="text-center"><?= $g['final_score']      !== null ? number_format($g['final_score'],     2) : '—' ?></td>
          <td class="text-center">
            <?php if ($gAvg !== null): ?>
              <strong style="color:<?= $passed?'#166534':'#991b1b' ?>"><?= number_format($gAvg,2) ?>/20</strong>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td class="text-center">
            <?php if ($gAvg !== null): ?>
              <span class="mention-badge <?= $mentClass ?>"><?= e($g['mention'] ?? '') ?></span>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="7" class="text-right">Moyenne du <?= e($semLabel) ?> :</td>
          <td class="text-center" style="color:<?= $semData['avg']>=10?'#166534':'#991b1b' ?>">
            <?= $semData['avg'] ? number_format($semData['avg'],2).'/20' : '—' ?>
          </td>
          <td class="text-center">
            <?php if ($semData['avg']): ?>
            <?php $mc = match(true) {
              $semData['avg']>=16=>'mention-tb',$semData['avg']>=14=>'mention-b',
              $semData['avg']>=12=>'mention-ab',$semData['avg']>=10=>'mention-p',default=>'mention-ins'
            }; ?>
            <span class="mention-badge <?= $mc ?>"><?= mention($semData['avg']) ?></span>
            <?php endif; ?>
          </td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php endforeach; ?>

  <!-- Récapitulatif -->
  <div class="bulletin-footer">
    <div class="footer-stat">
      <div class="footer-stat-value"><?= $avg ? number_format($avg,2).'/20' : '—' ?></div>
      <div class="footer-stat-label">Moyenne générale</div>
    </div>
    <div class="footer-stat">
      <div class="footer-stat-value" style="font-size:1.2rem"><?= $mention ?? '—' ?></div>
      <div class="footer-stat-label">Mention obtenue</div>
    </div>
    <div class="footer-stat">
      <div class="footer-stat-value"><?= $bulletin['validated_credits'] ?>/<?= $bulletin['total_credits'] ?></div>
      <div class="footer-stat-label">Crédits validés</div>
    </div>
    <div class="footer-stat">
      <div class="footer-stat-value">
        <?= $rank['position'] ? $rank['position'].'/'.$rank['total'] : '—' ?>
      </div>
      <div class="footer-stat-label">Classement promotion</div>
    </div>
    <div class="footer-stat">
      <div class="footer-stat-value" style="color:<?= $avg && $avg>=10?'#4ade80':'#f87171' ?>">
        <?= $avg && $avg >= 10 ? '✅ ADMIS' : '❌ AJOURNÉ' ?>
      </div>
      <div class="footer-stat-label">Décision du jury</div>
    </div>
  </div>

  <!-- Signatures -->
  <div class="signatures">
    <div class="sig-box">
      <div class="sig-line"></div>
      <div class="sig-label">Le Directeur des études</div>
    </div>
    <div class="sig-box">
      <div class="sig-line"></div>
      <div class="sig-label">Le Secrétaire général</div>
    </div>
    <div class="sig-box">
      <div class="sig-line"></div>
      <div class="sig-label">Cachet de l'établissement</div>
    </div>
  </div>

</div>
</body>
</html>
