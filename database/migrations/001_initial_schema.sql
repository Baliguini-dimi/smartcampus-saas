-- ============================================================
-- SmartCampus SaaS v2 — Schéma BDD Complet
-- Multi-tenant | Gamification | Finance | IA | LMD
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS smartcampus_saas;
CREATE DATABASE smartcampus_saas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE smartcampus_saas;

-- ============================================================
-- 1. PLANS D'ABONNEMENT
-- ============================================================
CREATE TABLE plans (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    name        VARCHAR(50) NOT NULL,           -- 'free', 'pro', 'premium'
    label       VARCHAR(100) NOT NULL,          -- 'Plan Gratuit', 'Plan Pro'
    price_month DECIMAL(10,2) DEFAULT 0,
    price_year  DECIMAL(10,2) DEFAULT 0,
    currency    VARCHAR(10)  DEFAULT 'FCFA',
    max_students  INT DEFAULT 50,
    max_courses   INT DEFAULT 10,
    max_professors INT DEFAULT 5,
    max_ai_calls  INT DEFAULT 20,               -- par mois
    features    JSON,                           -- liste des features activées
    is_active   TINYINT(1) DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. TENANTS (Établissements)
-- ============================================================
CREATE TABLE tenants (
    id           INT PRIMARY KEY AUTO_INCREMENT,
    name         VARCHAR(255) NOT NULL,
    slug         VARCHAR(100) UNIQUE NOT NULL,    -- 'iua', 'uvci'
    email        VARCHAR(255) UNIQUE NOT NULL,
    phone        VARCHAR(20),
    address      TEXT,
    city         VARCHAR(100),
    country      VARCHAR(100) DEFAULT 'Côte d\'Ivoire',
    logo         VARCHAR(255),
    primary_color VARCHAR(7) DEFAULT '#0b2b4f',
    accent_color  VARCHAR(7) DEFAULT '#ffb347',
    plan_id      INT DEFAULT 1,
    status       ENUM('trial','active','suspended','expired','cancelled') DEFAULT 'trial',
    trial_ends_at DATE,
    subscription_ends_at DATE,
    timezone     VARCHAR(50) DEFAULT 'Africa/Abidjan',
    locale       VARCHAR(10) DEFAULT 'fr',
    settings     JSON,                            -- config custom par établissement
    ai_calls_used INT DEFAULT 0,
    ai_calls_reset_at DATE,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (plan_id) REFERENCES plans(id),
    INDEX idx_slug (slug),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. UTILISATEURS
-- ============================================================
CREATE TABLE users (
    id               INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id        INT,                          -- NULL = super_admin
    email            VARCHAR(255) NOT NULL,
    password         VARCHAR(255) NOT NULL,
    first_name       VARCHAR(100) NOT NULL,
    last_name        VARCHAR(100) NOT NULL,
    role             ENUM('super_admin','admin','professor','student','parent') DEFAULT 'student',
    status           ENUM('active','inactive','suspended','deleted') DEFAULT 'active',
    phone            VARCHAR(20),
    avatar           VARCHAR(255),
    bio              TEXT,
    preferences      JSON,                         -- dark_mode, notifications, etc.
    -- Auth
    remember_token   VARCHAR(100),
    reset_token      VARCHAR(100),
    reset_expires_at TIMESTAMP NULL,
    email_verified_at TIMESTAMP NULL,
    -- Activité
    last_login_at    TIMESTAMP NULL,
    last_ip          VARCHAR(45),
    login_count      INT DEFAULT 0,
    -- Gamification
    xp_points        INT DEFAULT 0,
    level            INT DEFAULT 1,
    streak_days      INT DEFAULT 0,
    last_activity_at DATE,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    UNIQUE KEY unique_email_tenant (email, tenant_id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_role (role),
    INDEX idx_status (status),
    INDEX idx_reset_token (reset_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. ÉTUDIANTS
-- ============================================================
CREATE TABLE students (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id       INT NOT NULL,
    user_id         INT NOT NULL UNIQUE,
    matricule       VARCHAR(50) NOT NULL,
    department      VARCHAR(100),
    field_of_study  VARCHAR(150),
    level           VARCHAR(50),                  -- L1, L2, L3, M1, M2, D1
    academic_year   VARCHAR(9),                   -- 2024-2025
    enrollment_date DATE,
    graduation_date DATE,
    gpa             DECIMAL(4,2) DEFAULT 0.00,
    status          ENUM('active','suspended','graduated','dropped','on_leave') DEFAULT 'active',
    parent_email    VARCHAR(255),                 -- pour portail parents
    scholarship     TINYINT(1) DEFAULT 0,
    scholarship_amount DECIMAL(10,2) DEFAULT 0,
    notes           TEXT,                         -- notes internes admin
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_matricule_tenant (matricule, tenant_id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_department (department),
    INDEX idx_level (level),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. PROFESSEURS
-- ============================================================
CREATE TABLE professors (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id       INT NOT NULL,
    user_id         INT NOT NULL UNIQUE,
    employee_id     VARCHAR(50) NOT NULL,
    department      VARCHAR(100),
    specialization  VARCHAR(150),
    qualification   VARCHAR(100),                 -- PhD, Master, etc.
    office_location VARCHAR(100),
    office_hours    TEXT,
    hire_date       DATE,
    status          ENUM('active','on_leave','retired','terminated') DEFAULT 'active',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_tenant (employee_id, tenant_id),
    INDEX idx_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. COURS
-- ============================================================
CREATE TABLE courses (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id       INT NOT NULL,
    professor_id    INT,
    code            VARCHAR(50) NOT NULL,
    title           VARCHAR(255) NOT NULL,
    description     TEXT,
    objectives      TEXT,
    syllabus        TEXT,
    department      VARCHAR(100),
    level           VARCHAR(50),                  -- M1, L3, etc.
    credits         DECIMAL(4,1) DEFAULT 3,
    coefficient     DECIMAL(4,2) DEFAULT 1,
    capacity        INT DEFAULT 50,
    semester        TINYINT DEFAULT 1,
    academic_year   VARCHAR(9),
    type            ENUM('CM','TD','TP','Mixte') DEFAULT 'CM',
    status          ENUM('active','inactive','archived') DEFAULT 'active',
    -- Ressources
    resources       JSON,                         -- [{type, title, url}]
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)    REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (professor_id) REFERENCES professors(id) ON DELETE SET NULL,
    UNIQUE KEY unique_code_tenant_year (code, tenant_id, academic_year),
    INDEX idx_tenant (tenant_id),
    INDEX idx_semester (semester),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. INSCRIPTIONS AUX COURS
-- ============================================================
CREATE TABLE enrollments (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id       INT NOT NULL,
    course_id       INT NOT NULL,
    student_id      INT NOT NULL,
    enrolled_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status          ENUM('enrolled','dropped','completed','failed') DEFAULT 'enrolled',
    completion_pct  TINYINT DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)  REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (course_id, student_id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_course (course_id),
    INDEX idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. NOTES
-- ============================================================
CREATE TABLE grades (
    id               INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id        INT NOT NULL,
    enrollment_id    INT,
    course_id        INT NOT NULL,
    student_id       INT NOT NULL,
    professor_id     INT,
    -- Composantes de la note (pondérables)
    assignment_score DECIMAL(5,2),    -- TP/Devoir
    midterm_score    DECIMAL(5,2),    -- Partiel
    final_score      DECIMAL(5,2),    -- Examen final
    bonus_score      DECIMAL(5,2),    -- Bonus participation
    -- Pondérations (en %)
    assignment_weight TINYINT DEFAULT 20,
    midterm_weight    TINYINT DEFAULT 30,
    final_weight      TINYINT DEFAULT 50,
    -- Résultat calculé
    average_score    DECIMAL(5,2),
    letter_grade     VARCHAR(3),
    mention          VARCHAR(20),
    is_validated     TINYINT(1) DEFAULT 0,
    rattrapage_score DECIMAL(5,2),    -- Note de rattrapage
    comments         TEXT,
    graded_at        TIMESTAMP NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)    REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE SET NULL,
    FOREIGN KEY (course_id)    REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id)   REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (professor_id) REFERENCES professors(id) ON DELETE SET NULL,
    UNIQUE KEY unique_grade (course_id, student_id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. PRÉSENCES
-- ============================================================
CREATE TABLE attendance (
    id           INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id    INT NOT NULL,
    course_id    INT NOT NULL,
    student_id   INT NOT NULL,
    session_date DATE NOT NULL,
    status       ENUM('present','absent','late','excused') DEFAULT 'present',
    noted_by     INT,                             -- professor_id
    note         VARCHAR(255),
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)  REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (course_id, student_id, session_date),
    INDEX idx_tenant (tenant_id),
    INDEX idx_date (session_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. EMPLOI DU TEMPS
-- ============================================================
CREATE TABLE schedules (
    id           INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id    INT NOT NULL,
    course_id    INT NOT NULL,
    professor_id INT,
    day_of_week  TINYINT NOT NULL,                -- 1=Lundi ... 7=Dimanche
    start_time   TIME NOT NULL,
    end_time     TIME NOT NULL,
    classroom    VARCHAR(100),
    semester     TINYINT,
    academic_year VARCHAR(9),
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)    REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)    REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (professor_id) REFERENCES professors(id) ON DELETE SET NULL,
    INDEX idx_tenant (tenant_id),
    INDEX idx_day (day_of_week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 11. MESSAGES
-- ============================================================
CREATE TABLE messages (
    id           INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id    INT NOT NULL,
    sender_id    INT NOT NULL,
    recipient_id INT NOT NULL,
    subject      VARCHAR(255),
    content      TEXT NOT NULL,
    is_read      TINYINT(1) DEFAULT 0,
    read_at      TIMESTAMP NULL,
    parent_id    INT,                             -- pour les fils de discussion
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)    REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id)    REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id)    REFERENCES messages(id) ON DELETE SET NULL,
    INDEX idx_tenant (tenant_id),
    INDEX idx_recipient (recipient_id),
    INDEX idx_sender (sender_id),
    INDEX idx_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 12. ANNONCES
-- ============================================================
CREATE TABLE announcements (
    id           INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id    INT NOT NULL,
    author_id    INT NOT NULL,
    title        VARCHAR(255) NOT NULL,
    content      TEXT NOT NULL,
    priority     ENUM('low','medium','high','urgent') DEFAULT 'medium',
    target_role  ENUM('all','admin','professor','student','parent') DEFAULT 'all',
    target_dept  VARCHAR(100),
    is_published TINYINT(1) DEFAULT 1,
    published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at   TIMESTAMP NULL,
    views_count  INT DEFAULT 0,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_priority (priority),
    INDEX idx_published (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 13. IA — CONVERSATIONS ET MESSAGES
-- ============================================================
CREATE TABLE ai_conversations (
    id         INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id  INT NOT NULL,
    user_id    INT NOT NULL,
    title      VARCHAR(255) DEFAULT 'Nouvelle conversation',
    context    ENUM('general','course','grades','career') DEFAULT 'general',
    status     ENUM('active','archived') DEFAULT 'active',
    tokens_used INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ai_messages (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    conversation_id INT NOT NULL,
    role            ENUM('user','assistant','system') DEFAULT 'user',
    content         TEXT NOT NULL,
    tokens          INT DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES ai_conversations(id) ON DELETE CASCADE,
    INDEX idx_conversation (conversation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 14. QUIZ
-- ============================================================
CREATE TABLE quizzes (
    id           INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id    INT NOT NULL,
    course_id    INT NOT NULL,
    created_by   INT NOT NULL,                   -- professor user_id
    title        VARCHAR(255) NOT NULL,
    description  TEXT,
    time_limit   INT DEFAULT 0,                  -- minutes (0 = pas de limite)
    max_attempts INT DEFAULT 1,
    is_active    TINYINT(1) DEFAULT 1,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_course (course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_questions (
    id            INT PRIMARY KEY AUTO_INCREMENT,
    quiz_id       INT NOT NULL,
    question      TEXT NOT NULL,
    option_a      VARCHAR(500) NOT NULL,
    option_b      VARCHAR(500) NOT NULL,
    option_c      VARCHAR(500) NOT NULL,
    option_d      VARCHAR(500) NOT NULL,
    correct       ENUM('a','b','c','d') NOT NULL,
    explanation   TEXT,
    points        INT DEFAULT 1,
    position      INT DEFAULT 0,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
    INDEX idx_quiz (quiz_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quiz_attempts (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id   INT NOT NULL,
    quiz_id     INT NOT NULL,
    student_id  INT NOT NULL,
    answers     JSON,                            -- {question_id: 'a', ...}
    score       DECIMAL(5,2),
    max_score   INT,
    percentage  DECIMAL(5,2),
    passed      TINYINT(1) DEFAULT 0,
    started_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    finished_at TIMESTAMP NULL,
    FOREIGN KEY (tenant_id)  REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (quiz_id)    REFERENCES quizzes(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 15. GAMIFICATION
-- ============================================================
CREATE TABLE badges (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    code        VARCHAR(50) UNIQUE NOT NULL,     -- 'first_login', 'top_student'
    name        VARCHAR(100) NOT NULL,
    description TEXT,
    icon        VARCHAR(100),                    -- nom icône FA ou emoji
    color       VARCHAR(7) DEFAULT '#ffb347',
    xp_reward   INT DEFAULT 10,
    condition   JSON,                            -- condition de déclenchement
    is_active   TINYINT(1) DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_badges (
    id         INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id  INT NOT NULL,
    user_id    INT NOT NULL,
    badge_id   INT NOT NULL,
    earned_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (badge_id)  REFERENCES badges(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_badge (user_id, badge_id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE xp_transactions (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id   INT NOT NULL,
    user_id     INT NOT NULL,
    amount      INT NOT NULL,                    -- peut être négatif
    reason      VARCHAR(255),
    reference   VARCHAR(100),                   -- ex: 'quiz:42', 'badge:first_login'
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 16. NOTIFICATIONS
-- ============================================================
CREATE TABLE notifications (
    id         INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id  INT NOT NULL,
    user_id    INT NOT NULL,
    type       VARCHAR(100) NOT NULL,            -- 'new_grade', 'new_message', 'badge_earned'
    title      VARCHAR(255) NOT NULL,
    body       TEXT,
    icon       VARCHAR(50) DEFAULT 'fa-bell',
    link       VARCHAR(500),
    is_read    TINYINT(1) DEFAULT 0,
    read_at    TIMESTAMP NULL,
    data       JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 17. FINANCE (Frais de scolarité)
-- ============================================================
CREATE TABLE invoices (
    id           INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id    INT NOT NULL,
    student_id   INT NOT NULL,
    number       VARCHAR(50) UNIQUE NOT NULL,    -- INV-2025-00001
    amount       DECIMAL(10,2) NOT NULL,
    currency     VARCHAR(10) DEFAULT 'FCFA',
    status       ENUM('pending','paid','partial','cancelled','overdue') DEFAULT 'pending',
    due_date     DATE,
    description  TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)  REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
    id              INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id       INT NOT NULL,
    invoice_id      INT NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    method          ENUM('mobile_money','cash','bank_transfer','card') DEFAULT 'mobile_money',
    provider        VARCHAR(50),                 -- 'cinetpay', 'orange_money'
    transaction_id  VARCHAR(255),
    status          ENUM('pending','success','failed','refunded') DEFAULT 'pending',
    paid_at         TIMESTAMP NULL,
    receipt_url     VARCHAR(500),
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id)  REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    INDEX idx_tenant (tenant_id),
    INDEX idx_transaction (transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 18. ABONNEMENTS SAAS
-- ============================================================
CREATE TABLE subscriptions (
    id           INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id    INT NOT NULL,
    plan_id      INT NOT NULL,
    status       ENUM('trialing','active','past_due','cancelled','expired') DEFAULT 'trialing',
    amount       DECIMAL(10,2),
    currency     VARCHAR(10) DEFAULT 'FCFA',
    billing_cycle ENUM('monthly','yearly') DEFAULT 'monthly',
    starts_at    DATE,
    ends_at      DATE,
    cancelled_at TIMESTAMP NULL,
    transaction_id VARCHAR(255),
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id)   REFERENCES plans(id),
    INDEX idx_tenant (tenant_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 19. LOGS D'ACTIVITÉ
-- ============================================================
CREATE TABLE activity_logs (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    tenant_id   INT,
    user_id     INT,
    action      VARCHAR(100) NOT NULL,           -- 'login', 'grade.created', etc.
    subject     VARCHAR(100),                   -- 'user', 'grade', 'course'
    subject_id  INT,
    description TEXT,
    ip_address  VARCHAR(45),
    user_agent  VARCHAR(500),
    data        JSON,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_tenant (tenant_id),
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 20. RATE LIMITING
-- ============================================================
CREATE TABLE rate_limits (
    id         INT PRIMARY KEY AUTO_INCREMENT,
    key_hash   VARCHAR(64) NOT NULL,
    attempts   INT DEFAULT 1,
    locked_until TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_key (key_hash),
    INDEX idx_key (key_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DONNÉES INITIALES
-- ============================================================

-- Plans
INSERT INTO plans (name, label, price_month, price_year, max_students, max_courses, max_professors, max_ai_calls, features) VALUES
('free',    'Plan Gratuit (Essai)',  0,      0,       50,    10,   5,    20,   '["dashboard","students","courses","grades","messages","ai_basic"]'),
('pro',     'Plan Pro',             15000,  150000,  500,   100,  20,   200,  '["dashboard","students","courses","grades","messages","ai_full","quiz","gamification","pdf_export","announcements","attendance"]'),
('premium', 'Plan Premium',         35000,  350000,  99999, 9999, 999,  9999, '["all","white_label","custom_domain","priority_support","advanced_analytics","finance","sms","parent_portal"]');

-- Badges initiaux
INSERT INTO badges (code, name, description, icon, color, xp_reward) VALUES
('first_login',      'Première connexion',     'Vous vous êtes connecté pour la première fois',                'fa-door-open',      '#4CAF50', 10),
('first_message',    'Premier message',        'Vous avez envoyé votre premier message',                       'fa-envelope',       '#2196F3', 10),
('quiz_master',      'Maître des quiz',        'Vous avez réussi 5 quiz avec plus de 80%',                     'fa-trophy',         '#FF9800', 50),
('top_student',      'Top Étudiant',           'Vous êtes dans le top 3 de votre promotion',                   'fa-star',           '#FFD700', 100),
('perfect_score',    'Score Parfait',          'Vous avez obtenu 20/20 à un examen',                           'fa-crown',          '#9C27B0', 75),
('streak_7',         '7 jours consécutifs',    'Vous vous êtes connecté 7 jours d\'affilée',                   'fa-fire',           '#F44336', 30),
('streak_30',        '30 jours consécutifs',   'Vous vous êtes connecté 30 jours d\'affilée',                  'fa-fire-flame-curved','#FF5722', 100),
('course_completed', 'Cours terminé',          'Vous avez complété un cours à 100%',                           'fa-graduation-cap', '#00BCD4', 40),
('ai_explorer',      'Explorateur IA',         'Vous avez eu 10 conversations avec l\'assistant IA',           'fa-robot',          '#673AB7', 20),
('speed_learner',    'Apprenant rapide',       'Vous avez réussi un quiz en moins de 5 minutes',               'fa-bolt',           '#FFEB3B', 25),
('all_honors',       'Mention Très Bien',      'Vous avez obtenu la mention Très Bien ce semestre',            'fa-medal',          '#FFD700', 150),
('early_bird',       'Lève-tôt',               'Vous vous êtes connecté avant 7h du matin',                    'fa-sun',            '#FF9800', 15);

-- Super Admin par défaut
INSERT INTO users (id, tenant_id, email, password, first_name, last_name, role, status, email_verified_at)
VALUES (1, NULL,
    'superadmin@smartcampus.ci',
    '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMcJqkRRUmfFJpnXjR0.YxHrB2',  -- password: SmartAdmin2025!
    'Super', 'Admin', 'super_admin', 'active', NOW()
);

-- ============================================================
-- TENANT DE DÉMONSTRATION : IUA
-- ============================================================

INSERT INTO tenants (id, name, slug, email, phone, city, country, plan_id, status, trial_ends_at, primary_color, accent_color)
VALUES (1, 'Institut Universitaire d\'Abidjan', 'iua', 'contact@iua.ac.ci', '+22520000000',
        'Abidjan', 'Côte d\'Ivoire', 2, 'active', DATE_ADD(NOW(), INTERVAL 30 DAY), '#0b2b4f', '#ffb347');

-- Admin IUA
INSERT INTO users (tenant_id, email, password, first_name, last_name, role, status, email_verified_at)
VALUES (1, 'admin@iua.ac.ci',
    '$2y$12$LQv3c1yqBWVHxkd0LHAkCOYz6TtxMcJqkRRUmfFJpnXjR0.YxHrB2',  -- password: SmartAdmin2025!
    'Admin', 'IUA', 'admin', 'active', NOW());

SET FOREIGN_KEY_CHECKS = 1;
