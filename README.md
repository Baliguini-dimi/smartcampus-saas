# 🎓 SmartCampus SaaS

> La plateforme de gestion académique pensée pour l'Afrique francophone.

![PHP](https://img.shields.io/badge/PHP-8.2-blue?logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.0-orange?logo=mysql)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple?logo=bootstrap)
![License](https://img.shields.io/badge/License-MIT-green)

---

## ✨ Fonctionnalités

- 🏫 **Multi-établissements** — Architecture SaaS multi-tenant
- 👥 **Gestion académique** — Étudiants, Professeurs, Cours, Notes
- 🤖 **IA Pédagogique** — Génération de cours et quiz via Groq (LLaMA)
- 🏆 **Gamification** — XP, badges, classements, streaks
- 💬 **Communication** — Messagerie interne, annonces
- 💰 **Finance** — Frais de scolarité, CinetPay (Mobile Money)
- 📊 **Analytics** — Tableaux de bord, rapports, bulletins PDF
- 🔐 **Sécurité** — CSRF, bcrypt, rate limiting, RBAC

---

## 🚀 Installation locale (XAMPP)

### Prérequis
- XAMPP (PHP 8.2+, MySQL 8+)
- `mod_rewrite` activé dans Apache

### Étapes

**1. Cloner le repo**
```bash
git clone https://github.com/TON_USERNAME/smartcampus-saas.git
cd smartcampus-saas
```

**2. Copier dans htdocs**
```bash
# Windows
xcopy /E /I . C:\xampp\htdocs\smartcampus

# Linux/Mac
cp -r . /opt/lampp/htdocs/smartcampus
```

**3. Configurer l'environnement**
```bash
cp .env.example .env
# Éditer .env avec vos valeurs
```

**4. Créer la base de données**
```sql
-- Dans phpMyAdmin ou MySQL CLI :
CREATE DATABASE smartcampus_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**5. Importer le schéma**
```bash
mysql -u root smartcampus_saas < database/migrations/001_initial_schema.sql
```

**6. Accéder à l'application**
```
http://localhost/smartcampus/public
```

### Comptes de démonstration
| Rôle | Email | Mot de passe |
|------|-------|-------------|
| Super Admin | superadmin@smartcampus.ci | SmartAdmin2025! |
| Admin IUA | admin@iua.ac.ci | SmartAdmin2025! |

---

## 📁 Structure du projet

```
smartcampus/
├── app/
│   ├── Controllers/     # Logique métier
│   ├── Models/          # Accès base de données
│   ├── Middleware/      # Auth, Roles, Tenant, Throttle
│   └── Services/        # IA (Groq), Email, PDF, Paiement
├── core/
│   ├── Router.php       # Routeur URL propres
│   ├── bootstrap.php    # Initialisation app
│   ├── helpers.php      # Fonctions globales
│   └── Env.php          # Chargeur .env
├── database/
│   └── migrations/      # Schémas SQL
├── public/              # Point d'entrée web
│   ├── index.php
│   ├── assets/          # CSS, JS, images
│   └── .htaccess
├── resources/
│   └── views/           # Templates PHP
├── routes/
│   └── web.php          # Toutes les routes
├── storage/             # Logs, cache, uploads
├── .env.example         # Template de configuration
└── README.md
```

---

## 🔧 Configuration `.env`

| Variable | Description | Exemple |
|----------|-------------|---------|
| `APP_URL` | URL de base | `http://localhost/smartcampus/public` |
| `DB_NAME` | Nom de la BDD | `smartcampus_saas` |
| `GROQ_API_KEY` | Clé API Groq (IA) | `gsk_xxx...` |
| `APP_DEBUG` | Mode debug | `true` (local) / `false` (prod) |

---

## 🌿 Workflow Git

```bash
# Branches principales
main      → production stable
develop   → intégration des sprints

# Créer une branche de sprint
git checkout -b sprint/4-ai-service
git push origin sprint/4-ai-service

# Merger dans develop après tests
git checkout develop
git merge sprint/4-ai-service
```

---

## 📈 Roadmap

- [x] SPRINT 0 — Architecture MVC + Router + BDD
- [x] SPRINT 1 — Auth multi-tenant + Dashboard
- [x] SPRINT 2 — Étudiants + Cours + Notes + Professeurs
- [ ] SPRINT 3 — Service IA complet (chat, analyse)
- [ ] SPRINT 4 — Messagerie + Annonces + Notifications
- [ ] SPRINT 5 — Gamification (badges, XP, leaderboard)
- [ ] SPRINT 6 — Finance + CinetPay
- [ ] SPRINT 7 — Super Admin + Déploiement

---

## 👨‍💻 Développé par

**Dimitri Nelson BALIGUINI** — Master 1 Génie Informatique, IUA Abidjan

---

## 📄 Licence

MIT — Projet académique & commercial
