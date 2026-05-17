<?php
/**
 * @var array $course
 * @var array $gradeData
 * @var array $stats
 */
$pageTitle = 'Notes — ' . $course['code'];
$profId    = null;
if (has_role('professor')) {
    $db   = \App\Models\Database::getInstance();
    $stmt = $db->prepare("SELECT id FROM professors WHERE user_id = ? AND tenant_id = ?");
    $stmt->execute([auth_id(), tenant_id()]);
    $profRow = $stmt->fetch(\PDO::FETCH_ASSOC);
    $profId  = $profRow['id'] ?? null;
}
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= url('dashboard') ?>">Accueil</a>
      <span class="sc-breadcrumb__sep">›</span>
      <a href="<?= url('grades') ?>">Notes</a>
      <span class="sc-breadcrumb__sep">›</span>
      <span><?= e($course['code']) ?></span>
    </div>
    <h1 class="sc-page-title">
      <span><?= e($course['code']) ?></span> — Notes
    </h1>
    <p class="sc-page-subtitle"><?= e($course['title']) ?> · <?= $course['enrolled_count'] ?> étudiants inscrits</p>
  </div>

  <div style="display:flex;gap:var(--space-3)">
    <!-- Pondérations -->
    <button class="sc-btn sc-btn--ghost sc-btn--sm" data-modal="weightModal">
      <i class="fas fa-sliders-h"></i> Pondérations
    </button>
    <!-- Sauvegarder tout -->
    <button class="sc-btn sc-btn--primary" onclick="saveAllGrades()" id="saveAllBtn">
      <i class="fas fa-save"></i> Tout sauvegarder
    </button>
    <!-- Valider -->
    <?php if (has_role('admin')): ?>
    <button class="sc-btn sc-btn--gold"
      data-confirm="Valider définitivement toutes les notes de ce cours ? Cette action est irréversible."
      data-form="validateForm">
      <i class="fas fa-check-double"></i> Valider
    </button>
    <form id="validateForm" method="POST" action="<?= url('grades/validate') ?>" style="display:none">
      <?= csrf_field() ?>
      <input type="hidden" name="course_id" value="<?= $course['id'] ?>">
    </form>
    <?php endif; ?>
  </div>
</div>

<!-- Stats rapides -->
<?php if ($stats['graded'] > 0): ?>
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:var(--space-4);margin-bottom:var(--space-6)">
  <?php $statItems = [
    ['val'=> $stats['enrolled'],                         'lbl'=>'Inscrits',      'icon'=>'fa-users',         'color'=>'#3b82f6'],
    ['val'=> $stats['graded'],                           'lbl'=>'Notés',         'icon'=>'fa-pen',           'color'=>'#f59e0b'],
    ['val'=> $stats['avg_grade'] ? $stats['avg_grade'].'/20' : '—', 'lbl'=>'Moyenne',  'icon'=>'fa-chart-bar', 'color'=>'#0b2b4f'],
    ['val'=> $stats['passing'] . '/' . $stats['graded'], 'lbl'=>'Reçus',         'icon'=>'fa-check-circle',  'color'=>'#22c55e'],
    ['val'=> ($stats['pass_rate']??0) . '%',             'lbl'=>'Taux réussite', 'icon'=>'fa-graduation-cap','color'=>'#7c3aed'],
  ];
  foreach ($statItems as $si): ?>
  <div style="background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg);padding:var(--space-4);text-align:center">
    <i class="fas <?= $si['icon'] ?>" style="color:<?= $si['color'] ?>;font-size:1.1rem;margin-bottom:6px;display:block"></i>
    <div style="font-family:var(--font-display);font-size:1.1rem;font-weight:800;color:var(--c-navy)"><?= $si['val'] ?></div>
    <div style="font-size:.7rem;color:var(--c-text-muted)"><?= $si['lbl'] ?></div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Formulaire de saisie -->
<?php if (empty($gradeData)): ?>
  <div style="text-align:center;padding:3rem;background:var(--c-surface);border:1px solid var(--c-border);border-radius:var(--r-lg)">
    <div style="font-size:2.5rem;opacity:.3;margin-bottom:1rem">📝</div>
    <p style="color:var(--c-text-muted)">Aucun étudiant inscrit à ce cours pour l'instant.</p>
  </div>
<?php else: ?>

<div class="sc-card">
  <div class="sc-card__header">
    <h3 class="sc-card__title"><i class="fas fa-table"></i> Saisie des notes</h3>
    <div style="display:flex;align-items:center;gap:var(--space-3)">
      <!-- Remplissage rapide -->
      <div class="sc-input-group" style="width:auto">
        <i class="fas fa-search sc-input-group__icon"></i>
        <input type="text" class="sc-input sc-input--sm" placeholder="Rechercher étudiant..."
          id="studentSearch" oninput="filterStudents(this.value)"
          style="padding:7px 12px 7px 36px;width:200px">
      </div>
    </div>
  </div>

  <div style="overflow-x:auto">
    <table class="sc-table" id="gradesTable">
      <thead>
        <tr>
          <th style="min-width:200px">Étudiant</th>
          <th style="text-align:center;min-width:100px">
            Devoir
            <div style="font-size:.65rem;font-weight:400;opacity:.7" id="headerWeight_assignment">20%</div>
          </th>
          <th style="text-align:center;min-width:100px">
            Partiel
            <div style="font-size:.65rem;font-weight:400;opacity:.7" id="headerWeight_midterm">30%</div>
          </th>
          <th style="text-align:center;min-width:100px">
            Final
            <div style="font-size:.65rem;font-weight:400;opacity:.7" id="headerWeight_final">50%</div>
          </th>
          <th style="text-align:center;min-width:80px">Bonus</th>
          <th style="text-align:center;min-width:100px">Moyenne</th>
          <th style="text-align:center">Mention</th>
          <th style="min-width:140px">Commentaire</th>
          <th style="text-align:center;min-width:80px">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($gradeData as $row):
          $avg     = $row['average_score'];
          $isValidated = (bool) ($row['is_validated'] ?? false);
          $initials = strtoupper(substr($row['first_name'],0,1).substr($row['last_name'],0,1));
        ?>
        <tr class="student-row" data-name="<?= strtolower($row['first_name'].' '.$row['last_name'].' '.$row['matricule']) ?>">

          <!-- Étudiant -->
          <td>
            <div style="display:flex;align-items:center;gap:var(--space-3)">
              <?php if (!empty($row['avatar'])): ?>
                <img src="<?= e($row['avatar']) ?>" class="sc-avatar sc-avatar--sm">
              <?php else: ?>
                <div class="sc-avatar-placeholder sc-avatar-placeholder--sm"><?= $initials ?></div>
              <?php endif; ?>
              <div>
                <div style="font-weight:600;font-size:.875rem"><?= e($row['first_name'].' '.$row['last_name']) ?></div>
                <div style="font-size:.7rem;color:var(--c-text-muted)"><?= e($row['matricule']) ?></div>
              </div>
            </div>
          </td>

          <!-- Champs de notes -->
          <?php foreach (['assignment'=>$row['assignment_score'],'midterm'=>$row['midterm_score'],'final'=>$row['final_score']] as $field => $val): ?>
          <td style="text-align:center">
            <?php if ($isValidated): ?>
              <span style="font-weight:600;color:var(--c-text)"><?= $val !== null ? number_format($val,2) : '—' ?></span>
            <?php else: ?>
            <input type="number"
              class="score-input"
              data-student="<?= $row['student_id'] ?>"
              data-field="<?= $field ?>"
              min="0" max="20" step="0.25"
              value="<?= $val !== null ? number_format($val,2,'.','') : '' ?>"
              placeholder="—"
              style="width:72px;text-align:center;padding:6px;border:1px solid var(--c-border);border-radius:var(--r-sm);font-size:.85rem;outline:none"
              onfocus="this.style.borderColor='var(--c-navy)'"
              onblur="this.style.borderColor='var(--c-border)'"
              oninput="recalcRow(<?= $row['student_id'] ?>)">
            <?php endif; ?>
          </td>
          <?php endforeach; ?>

          <!-- Bonus -->
          <td style="text-align:center">
            <?php if ($isValidated): ?>
              <span style="color:var(--c-success)"><?= $row['bonus_score'] !== null ? '+'.number_format($row['bonus_score'],1) : '—' ?></span>
            <?php else: ?>
            <input type="number"
              class="score-input"
              data-student="<?= $row['student_id'] ?>"
              data-field="bonus"
              min="0" max="5" step="0.25"
              value="<?= $row['bonus_score'] !== null ? number_format($row['bonus_score'],2,'.','') : '' ?>"
              placeholder="0"
              style="width:58px;text-align:center;padding:6px;border:1px solid var(--c-border);border-radius:var(--r-sm);font-size:.85rem;outline:none"
              onfocus="this.style.borderColor='var(--c-gold)'"
              onblur="this.style.borderColor='var(--c-border)'"
              oninput="recalcRow(<?= $row['student_id'] ?>)">
            <?php endif; ?>
          </td>

          <!-- Moyenne calculée en live -->
          <td style="text-align:center" id="avg_<?= $row['student_id'] ?>">
            <?php if ($avg !== null): ?>
              <span style="font-weight:800;font-size:.95rem;color:<?= $avg>=10?'var(--c-success)':'var(--c-danger)' ?>">
                <?= number_format($avg,2) ?>/20
              </span>
            <?php else: ?>
              <span style="color:var(--c-text-muted);font-size:.85rem">—</span>
            <?php endif; ?>
          </td>

          <!-- Mention -->
          <td style="text-align:center" id="mention_<?= $row['student_id'] ?>">
            <?= $avg !== null ? mention_badge($avg) : '<span style="color:var(--c-text-muted)">—</span>' ?>
          </td>

          <!-- Commentaire -->
          <td>
            <?php if ($isValidated): ?>
              <span style="font-size:.8rem;color:var(--c-text-muted)"><?= e($row['comments'] ?? '') ?></span>
            <?php else: ?>
            <input type="text"
              class="comment-input"
              data-student="<?= $row['student_id'] ?>"
              value="<?= e($row['comments'] ?? '') ?>"
              placeholder="Commentaire..."
              style="width:130px;padding:6px;border:1px solid var(--c-border);border-radius:var(--r-sm);font-size:.8rem">
            <?php endif; ?>
          </td>

          <!-- Action individuelle -->
          <td style="text-align:center">
            <?php if ($isValidated): ?>
              <span class="sc-badge sc-badge--success"><i class="fas fa-lock"></i> Validé</span>
            <?php else: ?>
              <button class="sc-btn sc-btn--ghost sc-btn--sm"
                onclick="saveSingleGrade(<?= $row['student_id'] ?>, <?= $course['id'] ?>, this)"
                title="Sauvegarder">
                <i class="fas fa-save"></i>
              </button>
            <?php endif; ?>
          </td>

        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php endif; ?>

<!-- Modal Pondérations -->
<div class="sc-modal-overlay" id="weightModal">
  <div class="sc-modal" style="max-width:400px">
    <div class="sc-modal__header">
      <div class="sc-modal__title"><i class="fas fa-sliders-h"></i> Pondérations des notes</div>
      <button class="sc-modal__close" data-modal-close><i class="fas fa-times"></i></button>
    </div>
    <div class="sc-modal__body">
      <p style="font-size:.85rem;color:var(--c-text-muted);margin-bottom:var(--space-5)">
        Définissez le poids de chaque composante. La somme doit être égale à 100%.
      </p>
      <?php foreach (['assignment'=>['label'=>'Devoir / TP','default'=>20],'midterm'=>['label'=>'Partiel','default'=>30],'final'=>['label'=>'Examen final','default'=>50]] as $k => $w): ?>
      <div class="sc-form-group">
        <label class="sc-label"><?= $w['label'] ?></label>
        <div style="display:flex;align-items:center;gap:var(--space-3)">
          <input type="range" id="range_<?= $k ?>" min="0" max="100" value="<?= $w['default'] ?>"
            style="flex:1;accent-color:var(--c-navy)"
            oninput="updateWeight('<?= $k ?>', this.value)">
          <span id="val_<?= $k ?>" style="width:42px;text-align:right;font-weight:700;color:var(--c-navy)"><?= $w['default'] ?>%</span>
        </div>
      </div>
      <?php endforeach; ?>
      <div style="text-align:center;padding:var(--space-3);background:var(--c-bg);border-radius:var(--r-md)">
        Total : <span id="weightTotal" style="font-weight:800;color:var(--c-navy)">100</span>%
      </div>
    </div>
    <div class="sc-modal__footer">
      <button class="sc-btn sc-btn--ghost" data-modal-close>Fermer</button>
      <button class="sc-btn sc-btn--primary" onclick="applyWeights();document.getElementById('weightModal').classList.remove('open')">
        Appliquer
      </button>
    </div>
  </div>
</div>

<script>
// ── Pondérations globales ────────────────────────────────────────────────────
let weights = { assignment: 20, midterm: 30, final: 50 };

function updateWeight(key, val) {
  weights[key] = parseInt(val);
  document.getElementById('val_' + key).textContent = val + '%';
  const total = Object.values(weights).reduce((a,b)=>a+b,0);
  document.getElementById('weightTotal').textContent = total;
  document.getElementById('weightTotal').style.color = total === 100 ? 'var(--c-success)' : 'var(--c-danger)';
}

function applyWeights() {
  const total = Object.values(weights).reduce((a,b)=>a+b,0);
  if (total !== 100) { SC.toast('La somme des pondérations doit être égale à 100%.','error'); return; }
  // Mettre à jour les en-têtes
  Object.keys(weights).forEach(k => {
    const h = document.getElementById('headerWeight_' + k);
    if (h) h.textContent = weights[k] + '%';
  });
  // Recalculer toutes les lignes
  document.querySelectorAll('[data-student]').forEach(el => {
    const id = el.dataset.student;
    if (id) recalcRow(parseInt(id));
  });
  SC.toast('Pondérations appliquées à toutes les lignes.','success');
}

// ── Calcul de moyenne en live ─────────────────────────────────────────────────
function recalcRow(studentId) {
  const get = (field) => {
    const el = document.querySelector(`.score-input[data-student="${studentId}"][data-field="${field}"]`);
    return el && el.value !== '' ? parseFloat(el.value) : null;
  };

  const a = get('assignment'), m = get('midterm'), f = get('final'), b = get('bonus');
  let total = 0, weight = 0;
  if (a !== null) { total += a * weights.assignment; weight += weights.assignment; }
  if (m !== null) { total += m * weights.midterm;    weight += weights.midterm; }
  if (f !== null) { total += f * weights.final;      weight += weights.final; }

  const avgEl    = document.getElementById('avg_' + studentId);
  const mentionEl= document.getElementById('mention_' + studentId);

  if (weight === 0) {
    avgEl.innerHTML    = '<span style="color:var(--c-text-muted);font-size:.85rem">—</span>';
    mentionEl.innerHTML= '<span style="color:var(--c-text-muted)">—</span>';
    return;
  }

  let avg = total / weight;
  if (b !== null) avg = Math.min(20, avg + b);
  avg = Math.round(avg * 100) / 100;

  const color = avg >= 10 ? 'var(--c-success)' : 'var(--c-danger)';
  avgEl.innerHTML = `<span style="font-weight:800;font-size:.95rem;color:${color}">${avg.toFixed(2)}/20</span>`;

  const mentions = [[16,'Très Bien','success'],[14,'Bien','info'],[12,'Assez Bien','primary'],[10,'Passable','warning'],[0,'Insuffisant','danger']];
  const m2 = mentions.find(([min]) => avg >= min);
  mentionEl.innerHTML = `<span class="sc-badge sc-badge--${m2[2]}">${m2[1]}</span>`;
}

// ── Sauvegarde individuelle ───────────────────────────────────────────────────
async function saveSingleGrade(studentId, courseId, btn) {
  const get = (field) => {
    const el = document.querySelector(`.score-input[data-student="${studentId}"][data-field="${field}"]`);
    return el ? el.value : '';
  };
  const comment = document.querySelector(`.comment-input[data-student="${studentId}"]`)?.value || '';

  SC.setLoading(btn, true);
  const res = await SC.post('<?= url('grades/save') ?>', {
    _token: '<?= csrf_token() ?>',
    course_id: courseId, student_id: studentId,
    assignment: get('assignment'), midterm: get('midterm'),
    final: get('final'), bonus: get('bonus'),
    assignment_weight: weights.assignment, midterm_weight: weights.midterm, final_weight: weights.final,
    comments: comment,
    professor_id: <?= $profId ?? 'null' ?>
  });
  SC.setLoading(btn, false);

  if (res.ok && res.data.success) {
    SC.toast('Note sauvegardée ✓', 'success', 2000);
    btn.innerHTML = '<i class="fas fa-check" style="color:var(--c-success)"></i>';
    setTimeout(() => { btn.innerHTML = '<i class="fas fa-save"></i>'; }, 2000);
  } else {
    SC.toast(res.data?.message || 'Erreur lors de la sauvegarde.', 'error');
  }
}

// ── Sauvegarder tout ─────────────────────────────────────────────────────────
async function saveAllGrades() {
  const btn = document.getElementById('saveAllBtn');
  SC.setLoading(btn, true);

  const gradesData = {};
  document.querySelectorAll('[data-student]').forEach(el => {
    const id    = el.dataset.student;
    const field = el.dataset.field;
    if (!gradesData[id]) gradesData[id] = { professor_id: <?= $profId ?? 'null' ?> };
    gradesData[id][field]                 = el.value;
    gradesData[id]['assignment_weight']   = weights.assignment;
    gradesData[id]['midterm_weight']      = weights.midterm;
    gradesData[id]['final_weight']        = weights.final;
  });
  document.querySelectorAll('.comment-input').forEach(el => {
    const id = el.dataset.student;
    if (gradesData[id]) gradesData[id]['comments'] = el.value;
  });

  const res = await SC.post('<?= url('grades/bulk') ?>', {
    _token: '<?= csrf_token() ?>',
    course_id: <?= $course['id'] ?>,
    grades: gradesData
  });

  SC.setLoading(btn, false);
  if (res.ok && res.data.success) {
    SC.toast(res.data.message, 'success');
  } else {
    SC.toast(res.data?.message || 'Erreur.', 'error');
  }
}

// ── Recherche étudiant ────────────────────────────────────────────────────────
function filterStudents(q) {
  q = q.toLowerCase().trim();
  document.querySelectorAll('.student-row').forEach(row => {
    const name = row.dataset.name || '';
    row.style.display = !q || name.includes(q) ? '' : 'none';
  });
}
</script>
