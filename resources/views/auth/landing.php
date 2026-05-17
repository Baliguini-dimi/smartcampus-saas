<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SmartCampus — La plateforme académique pensée pour l'Afrique</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <style>
    body { padding-top: 0; }

    /* Hero */
    .hero {
      background: var(--grad-navy);
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      position: relative;
      overflow: hidden;
    }
    .hero::before {
      content: '';
      position: absolute;
      width: 600px; height: 600px;
      background: radial-gradient(circle, rgba(255,179,71,.12), transparent 70%);
      top: -150px; right: -150px;
      pointer-events: none;
    }
    .hero::after {
      content: '';
      position: absolute;
      width: 400px; height: 400px;
      background: radial-gradient(circle, rgba(255,255,255,.04), transparent 70%);
      bottom: -100px; left: -100px;
      pointer-events: none;
    }

    /* Navbar landing */
    .landing-nav {
      display: flex;
      align-items: center;
      padding: 1.5rem 4rem;
      z-index: 10;
    }
    .landing-nav__links { display: flex; gap: 2rem; margin: 0 auto; }
    .landing-nav__links a { color: rgba(255,255,255,.8); font-size: .9rem; text-decoration: none; transition: .2s; }
    .landing-nav__links a:hover { color: var(--c-gold); }

    /* Hero content */
    .hero__content {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      padding: 4rem 2rem;
      z-index: 1;
    }
    .hero__badge {
      display: inline-flex;
      align-items: center;
      gap: .5rem;
      background: rgba(255,179,71,.15);
      border: 1px solid rgba(255,179,71,.3);
      color: var(--c-gold);
      padding: .4rem 1rem;
      border-radius: var(--r-full);
      font-size: .8rem;
      font-weight: 600;
      margin-bottom: 1.5rem;
      animation: pulse 2.5s infinite;
    }
    .hero__title {
      font-family: var(--font-display);
      font-size: clamp(2.5rem, 5vw, 4rem);
      font-weight: 800;
      color: #fff;
      line-height: 1.15;
      max-width: 800px;
      margin-bottom: 1.5rem;
    }
    .hero__title span { color: var(--c-gold); }
    .hero__subtitle {
      color: rgba(255,255,255,.75);
      font-size: 1.1rem;
      max-width: 560px;
      line-height: 1.7;
      margin-bottom: 2.5rem;
    }
    .hero__cta { display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; }
    .hero__stats {
      display: flex;
      gap: 3rem;
      margin-top: 4rem;
      padding-top: 2rem;
      border-top: 1px solid rgba(255,255,255,.1);
    }
    .hero__stat-value { font-family: var(--font-display); font-size: 2rem; font-weight: 800; color: var(--c-gold); }
    .hero__stat-label { font-size: .8rem; color: rgba(255,255,255,.6); margin-top: 2px; }

    /* Sections */
    .section { padding: 6rem 4rem; max-width: 1200px; margin: 0 auto; }
    .section-tag {
      display: inline-block;
      background: rgba(11,43,79,.08);
      color: var(--c-navy);
      padding: .3rem .9rem;
      border-radius: var(--r-full);
      font-size: .75rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .1em;
      margin-bottom: 1rem;
    }
    .section-title {
      font-family: var(--font-display);
      font-size: clamp(1.8rem, 3vw, 2.5rem);
      font-weight: 800;
      color: var(--c-navy);
      margin-bottom: 1rem;
      line-height: 1.2;
    }
    .section-title span { color: var(--c-gold-dark); }
    .section-subtitle { color: var(--c-text-muted); font-size: 1rem; max-width: 560px; line-height: 1.7; }

    /* Features grid */
    .features-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin-top: 3rem; }
    .feature-card {
      padding: 2rem;
      border: 1px solid var(--c-border);
      border-radius: var(--r-lg);
      background: var(--c-surface);
      transition: all .25s;
    }
    .feature-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); border-color: var(--c-gold); }
    .feature-icon {
      width: 52px; height: 52px;
      border-radius: var(--r-md);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.25rem;
      margin-bottom: 1.25rem;
    }
    .feature-title { font-family: var(--font-display); font-weight: 700; color: var(--c-navy); margin-bottom: .5rem; }
    .feature-desc { color: var(--c-text-muted); font-size: .875rem; line-height: 1.6; }

    /* Pricing */
    .pricing-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem; margin-top: 3rem; }
    .price-card {
      border: 2px solid var(--c-border);
      border-radius: var(--r-xl);
      padding: 2rem;
      background: var(--c-surface);
      position: relative;
      transition: all .25s;
    }
    .price-card:hover { box-shadow: var(--shadow-lg); }
    .price-card.popular { border-color: var(--c-navy); }
    .price-badge {
      position: absolute;
      top: -12px; left: 50%;
      transform: translateX(-50%);
      background: var(--grad-navy);
      color: #fff;
      padding: 4px 16px;
      border-radius: var(--r-full);
      font-size: .72rem;
      font-weight: 700;
      white-space: nowrap;
    }
    .price-plan { font-family: var(--font-display); font-weight: 700; color: var(--c-navy); margin-bottom: .5rem; }
    .price-amount {
      font-family: var(--font-display);
      font-size: 2.5rem;
      font-weight: 800;
      color: var(--c-navy);
      margin: 1rem 0;
    }
    .price-amount sup { font-size: 1rem; vertical-align: super; }
    .price-amount span { font-size: 1rem; color: var(--c-text-muted); font-weight: 400; }
    .price-features { list-style: none; margin: 1.5rem 0; }
    .price-features li {
      display: flex; align-items: center; gap: .6rem;
      padding: .4rem 0; font-size: .875rem; color: var(--c-text-muted);
      border-bottom: 1px solid var(--c-border-light);
    }
    .price-features li i { color: var(--c-success); font-size: .8rem; }
    .price-features li.off { text-decoration: line-through; opacity: .5; }
    .price-features li.off i { color: var(--c-text-light); }

    /* Footer */
    .landing-footer {
      background: var(--c-navy-dark);
      color: rgba(255,255,255,.6);
      text-align: center;
      padding: 2rem;
      font-size: .875rem;
    }

    @media (max-width: 768px) {
      .landing-nav { padding: 1rem; }
      .landing-nav__links { display: none; }
      .section { padding: 4rem 1.5rem; }
      .features-grid, .pricing-grid { grid-template-columns: 1fr; }
      .hero__stats { gap: 1.5rem; flex-wrap: wrap; justify-content: center; }
    }
  </style>
</head>
<body>

<!-- ═══ HERO ═══════════════════════════════════════════════════════ -->
<section class="hero">

  <!-- Navbar -->
  <nav class="landing-nav">
    <div style="display:flex;align-items:center;gap:.75rem;color:#fff;font-family:var(--font-display);font-size:1.2rem;font-weight:700">
      <div class="sc-navbar__brand-icon"><i class="fas fa-graduation-cap"></i></div>
      Smart<span style="color:var(--c-gold)">Campus</span>
    </div>
    <div class="landing-nav__links">
      <a href="#features">Fonctionnalités</a>
      <a href="#pricing">Tarifs</a>
      <a href="#about">À propos</a>
    </div>
    <div style="display:flex;gap:.75rem;margin-left:auto">
      <a href="<?= url('auth/login') ?>" class="sc-btn sc-btn--ghost" style="background:rgba(255,255,255,.1);color:#fff;border-color:rgba(255,255,255,.2)">
        Connexion
      </a>
      <a href="<?= url('auth/register') ?>" class="sc-btn sc-btn--gold">
        Essai gratuit
      </a>
    </div>
  </nav>

  <!-- Content -->
  <div class="hero__content">
    <div class="hero__badge">
      <i class="fas fa-star"></i> Nouvelle version 2.0 disponible
    </div>

    <h1 class="hero__title">
      La plateforme académique<br>
      <span>pensée pour l'Afrique</span>
    </h1>

    <p class="hero__subtitle">
      Gérez votre établissement, automatisez les tâches administratives et
      propulsez la réussite de vos étudiants grâce à l'intelligence artificielle.
    </p>

    <div class="hero__cta">
      <a href="<?= url('auth/register') ?>" class="sc-btn sc-btn--gold sc-btn--lg">
        <i class="fas fa-rocket"></i>
        Démarrer gratuitement — 30 jours
      </a>
      <a href="#features" class="sc-btn sc-btn--lg"
        style="background:rgba(255,255,255,.1);color:#fff;border:2px solid rgba(255,255,255,.2)">
        <i class="fas fa-play-circle"></i>
        Voir une démo
      </a>
    </div>

    <div class="hero__stats">
      <div style="text-align:center">
        <div class="hero__stat-value">50+</div>
        <div class="hero__stat-label">Établissements</div>
      </div>
      <div style="text-align:center">
        <div class="hero__stat-value">10k+</div>
        <div class="hero__stat-label">Étudiants actifs</div>
      </div>
      <div style="text-align:center">
        <div class="hero__stat-value">99%</div>
        <div class="hero__stat-label">Satisfaction</div>
      </div>
      <div style="text-align:center">
        <div class="hero__stat-value">4.9★</div>
        <div class="hero__stat-label">Note moyenne</div>
      </div>
    </div>
  </div>

</section>

<!-- ═══ FEATURES ════════════════════════════════════════════════════ -->
<section id="features" style="background:var(--c-bg);padding:6rem 0">
  <div class="section">
    <div style="text-align:center;margin-bottom:1rem">
      <span class="section-tag">Fonctionnalités</span>
    </div>
    <div style="text-align:center">
      <h2 class="section-title">Tout ce dont vous avez besoin,<br><span>en un seul endroit</span></h2>
      <p class="section-subtitle" style="margin:0 auto">
        SmartCampus regroupe toutes les fonctionnalités académiques, pédagogiques et administratives dans une interface moderne.
      </p>
    </div>

    <div class="features-grid">
      <?php foreach ([
        ['icon'=>'fa-robot',        'color'=>'#7c3aed', 'bg'=>'rgba(124,58,237,.1)',  'title'=>'IA Pédagogique',       'desc'=>'Génération de cours, quiz automatiques, détection des étudiants en difficulté et recommandations personnalisées.'],
        ['icon'=>'fa-chart-line',   'color'=>'#3b82f6', 'bg'=>'rgba(59,130,246,.1)',  'title'=>'Analytics Avancés',    'desc'=>'Tableaux de bord interactifs, rapports de performance, prédictions de résultats et statistiques en temps réel.'],
        ['icon'=>'fa-trophy',       'color'=>'#f59e0b', 'bg'=>'rgba(245,158,11,.1)',  'title'=>'Gamification',         'desc'=>'Badges, points XP, classements et défis pour engager vos étudiants et les encourager à exceller.'],
        ['icon'=>'fa-coins',        'color'=>'#22c55e', 'bg'=>'rgba(34,197,94,.1)',   'title'=>'Gestion Financière',   'desc'=>'Frais de scolarité, paiements Mobile Money (CinetPay), reçus PDF automatiques et suivi des impayés.'],
        ['icon'=>'fa-comments',     'color'=>'#ef4444', 'bg'=>'rgba(239,68,68,.1)',   'title'=>'Communication',        'desc'=>'Messagerie interne, annonces ciblées, portail parents et notifications en temps réel.'],
        ['icon'=>'fa-building',     'color'=>'#0b2b4f', 'bg'=>'rgba(11,43,79,.1)',    'title'=>'Multi-établissements', 'desc'=>'Architecture SaaS multi-tenant avec isolation complète des données, white-label et domaines personnalisés.'],
      ] as $f): ?>
      <div class="feature-card">
        <div class="feature-icon" style="background:<?= $f['bg'] ?>">
          <i class="fas <?= $f['icon'] ?>" style="color:<?= $f['color'] ?>"></i>
        </div>
        <div class="feature-title"><?= $f['title'] ?></div>
        <p class="feature-desc"><?= $f['desc'] ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ PRICING ═════════════════════════════════════════════════════ -->
<section id="pricing" style="background:white;padding:6rem 0">
  <div class="section">
    <div style="text-align:center;margin-bottom:3rem">
      <span class="section-tag">Tarifs</span>
      <h2 class="section-title">Des prix adaptés<br><span>au marché africain</span></h2>
      <p class="section-subtitle" style="margin:0 auto">
        Commencez gratuitement pendant 30 jours. Pas de carte de crédit requise.
      </p>
    </div>

    <div class="pricing-grid">
      <?php foreach ([
        ['plan'=>'Gratuit', 'price'=>'0', 'unit'=>'FCFA/mois', 'popular'=>false, 'color'=>'#64748b',
         'features'=>[
           ['Jusqu\'à 50 étudiants', true], ['10 cours maximum', true], ['Dashboard basique', true],
           ['20 requêtes IA/mois', true], ['Support email', true],
           ['Quiz automatiques', false], ['Export PDF', false], ['Gamification', false],
         ]],
        ['plan'=>'Pro', 'price'=>'15 000', 'unit'=>'FCFA/mois', 'popular'=>true, 'color'=>'#0b2b4f',
         'features'=>[
           ['500 étudiants', true], ['Cours illimités', true], ['IA complète (200 req/mois)', true],
           ['Quiz auto-générés', true], ['Export PDF bulletins', true], ['Gamification complète', true],
           ['Présences & emploi du temps', true], ['Support prioritaire', true],
         ]],
        ['plan'=>'Premium', 'price'=>'35 000', 'unit'=>'FCFA/mois', 'popular'=>false, 'color'=>'#7c3aed',
         'features'=>[
           ['Étudiants illimités', true], ['IA illimitée', true], ['White-label complet', true],
           ['Domaine personnalisé', true], ['Portail parents', true], ['Gestion financière', true],
           ['SMS & notifications push', true], ['Support dédié 24/7', true],
         ]],
      ] as $p): ?>
      <div class="price-card <?= $p['popular'] ? 'popular' : '' ?>">
        <?php if ($p['popular']): ?>
          <div class="price-badge">⭐ Le plus populaire</div>
        <?php endif; ?>
        <div class="price-plan"><?= $p['plan'] ?></div>
        <div class="price-amount" style="color:<?= $p['color'] ?>">
          <?= $p['price'] ?> <span><?= $p['unit'] ?></span>
        </div>
        <ul class="price-features">
          <?php foreach ($p['features'] as [$label, $included]): ?>
          <li class="<?= !$included ? 'off' : '' ?>">
            <i class="fas <?= $included ? 'fa-check' : 'fa-times' ?>" style="color:<?= $included ? 'var(--c-success)' : 'var(--c-text-light)' ?>"></i>
            <?= $label ?>
          </li>
          <?php endforeach; ?>
        </ul>
        <a href="<?= url('auth/register') ?>" class="sc-btn sc-btn--full <?= $p['popular'] ? 'sc-btn--primary' : 'sc-btn--outline' ?>">
          <?= $p['price'] === '0' ? 'Commencer gratuitement' : 'Choisir ce plan' ?>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══ CTA FINAL ════════════════════════════════════════════════════ -->
<section style="background:var(--grad-navy);padding:5rem 2rem;text-align:center">
  <div style="max-width:600px;margin:0 auto">
    <h2 style="font-family:var(--font-display);font-size:2.2rem;font-weight:800;color:#fff;margin-bottom:1rem">
      Prêt à transformer<br><span style="color:var(--c-gold)">votre établissement ?</span>
    </h2>
    <p style="color:rgba(255,255,255,.75);margin-bottom:2rem;font-size:1rem">
      Rejoignez les établissements qui font confiance à SmartCampus.<br>
      30 jours gratuits, sans engagement.
    </p>
    <a href="<?= url('auth/register') ?>" class="sc-btn sc-btn--gold sc-btn--lg">
      <i class="fas fa-rocket"></i>
      Démarrer maintenant — C'est gratuit
    </a>
  </div>
</section>

<!-- ═══ FOOTER ═══════════════════════════════════════════════════════ -->
<footer class="landing-footer">
  <p>© <?= date('Y') ?> SmartCampus — La plateforme académique pensée pour l'Afrique francophone.</p>
  <p style="margin-top:.5rem;font-size:.78rem;opacity:.6">
    Développé avec ❤️ en Côte d'Ivoire
  </p>
</footer>

</body>
</html>
