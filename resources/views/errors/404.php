<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>404 — Page introuvable · SmartCampus</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    *{margin:0;padding:0;box-sizing:border-box}
    body{font-family:'DM Sans',sans-serif;background:#f4f6fb;display:flex;align-items:center;justify-content:center;min-height:100vh;color:#1e293b}
    .box{text-align:center;max-width:520px;padding:3rem 2rem;animation:up .5s ease}
    @keyframes up{from{opacity:0;transform:translateY(20px)}}
    .code{font-family:'Syne',sans-serif;font-size:7rem;font-weight:800;color:#0b2b4f;line-height:1;background:linear-gradient(135deg,#0b2b4f,#1a4a7a);-webkit-background-clip:text;-webkit-text-fill-color:transparent}
    .icon{font-size:3rem;margin:1rem 0;opacity:.3}
    h2{font-family:'Syne',sans-serif;font-size:1.5rem;font-weight:700;color:#0b2b4f;margin-bottom:.75rem}
    p{color:#64748b;font-size:.95rem;margin-bottom:2rem;line-height:1.6}
    .btn{display:inline-flex;align-items:center;gap:.5rem;padding:12px 28px;background:linear-gradient(135deg,#0b2b4f,#1a4a7a);color:#fff;text-decoration:none;border-radius:10px;font-weight:600;font-size:.9rem;transition:.2s}
    .btn:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(11,43,79,.25)}
    .btn-ghost{background:transparent;color:#0b2b4f;border:2px solid #e2e8f0;margin-left:.75rem}
    .btn-ghost:hover{border-color:#0b2b4f;background:#f4f6fb}
  </style>
</head>
<body>
  <div class="box">
    <div class="code">404</div>
    <div class="icon"><i class="fas fa-map-signs"></i></div>
    <h2>Page introuvable</h2>
    <p>La page que vous recherchez n'existe pas ou a été déplacée.<br>Vérifiez l'URL ou retournez à l'accueil.</p>
    <div>
      <a href="javascript:history.back()" class="btn btn-ghost">
        <i class="fas fa-arrow-left"></i> Retour
      </a>
      <a href="/" class="btn">
        <i class="fas fa-home"></i> Accueil
      </a>
    </div>
  </div>
</body>
</html>
