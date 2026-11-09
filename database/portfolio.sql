-- Portfolio database: schema + sample records.
-- Import with phpMyAdmin (Import tab) or:  mysql -u root < database/portfolio.sql
-- Re-importing resets the data to this state.

CREATE DATABASE IF NOT EXISTS portfolio_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portfolio_db;

-- ============================================================
--  Portfolio database schema  (MySQL 5.7+ / MariaDB 10.3+)
--  Engine: InnoDB, charset: utf8mb4
--  Normal form: 3NF for transactional tables; project <-> technology
--  is a many-to-many resolved through project_technologies.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS project_technologies;
DROP TABLE IF EXISTS technologies;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS project_categories;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS education;
DROP TABLE IF EXISTS experience;
DROP TABLE IF EXISTS skills;
DROP TABLE IF EXISTS skill_categories;
DROP TABLE IF EXISTS metrics;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------- identity & site-wide content ----------

CREATE TABLE admins (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username       VARCHAR(40)  NOT NULL,
    display_name   VARCHAR(80)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at  TIMESTAMP    NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Key/value store for the editable copy that appears on the public pages.
CREATE TABLE settings (
    setting_key    VARCHAR(64)  NOT NULL,
    setting_value  TEXT         NOT NULL,
    label          VARCHAR(120) NOT NULL,
    input_type     ENUM('text','textarea','url','email','date') NOT NULL DEFAULT 'text',
    sort_order     SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Headline numbers shown on the home page (animated counters).
CREATE TABLE metrics (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    prefix      VARCHAR(8)   NOT NULL DEFAULT '',
    value_num   DECIMAL(8,2) NOT NULL,
    decimals    TINYINT UNSIGNED NOT NULL DEFAULT 0,
    suffix      VARCHAR(16)  NOT NULL DEFAULT '',
    label       VARCHAR(80)  NOT NULL,
    detail      VARCHAR(200) NOT NULL DEFAULT '',
    is_visible  TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- skills ----------

CREATE TABLE skill_categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(60)  NOT NULL,
    blurb       VARCHAR(200) NOT NULL DEFAULT '',
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_skill_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE skills (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id   INT UNSIGNED NOT NULL,
    name          VARCHAR(60)  NOT NULL,
    proficiency   TINYINT UNSIGNED NOT NULL DEFAULT 5,   -- 1..10, self-assessed
    status        ENUM('core','learning') NOT NULL DEFAULT 'core',
    sort_order    SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_skills_cat_name (category_id, name),
    CONSTRAINT fk_skills_category FOREIGN KEY (category_id)
        REFERENCES skill_categories (id) ON DELETE CASCADE,
    CONSTRAINT ck_skills_prof CHECK (proficiency BETWEEN 1 AND 10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- education & experience ----------

CREATE TABLE education (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind         ENUM('degree','self_study','certification') NOT NULL DEFAULT 'degree',
    status       ENUM('completed','in_progress','planned')   NOT NULL DEFAULT 'in_progress',
    institution  VARCHAR(120) NOT NULL,
    title        VARCHAR(160) NOT NULL,
    start_date   DATE         NULL,
    end_date     DATE         NULL,
    grade_label  VARCHAR(30)  NOT NULL DEFAULT '',
    grade_value  VARCHAR(30)  NOT NULL DEFAULT '',
    description  TEXT         NOT NULL,
    sort_order   SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE courses (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    education_id  INT UNSIGNED NOT NULL,
    title         VARCHAR(80)  NOT NULL,
    sort_order    SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    CONSTRAINT fk_courses_education FOREIGN KEY (education_id)
        REFERENCES education (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE experience (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role          VARCHAR(120) NOT NULL,
    organization  VARCHAR(160) NOT NULL,
    short_name    VARCHAR(60)  NOT NULL DEFAULT '',
    org_url       VARCHAR(255) NOT NULL DEFAULT '',
    start_date    DATE         NOT NULL,
    end_date      DATE         NULL,                      -- NULL = current role
    summary       VARCHAR(400) NOT NULL,
    highlights    TEXT         NOT NULL,                  -- one bullet per line
    sort_order    SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- projects ----------

CREATE TABLE project_categories (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(60)  NOT NULL,
    slug        VARCHAR(60)  NOT NULL,
    sort_order  SMALLINT     NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_project_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug             VARCHAR(80)  NOT NULL,
    title            VARCHAR(120) NOT NULL,
    tagline          VARCHAR(200) NOT NULL,
    summary          VARCHAR(500) NOT NULL,
    details          TEXT         NOT NULL,               -- one paragraph/bullet per line
    category_id      INT UNSIGNED NOT NULL,
    status           ENUM('production','shipped','prototype','research','in_development') NOT NULL DEFAULT 'shipped',
    year_label       VARCHAR(20)  NOT NULL DEFAULT '',
    repo_url         VARCHAR(255) NOT NULL DEFAULT '',
    live_url         VARCHAR(255) NOT NULL DEFAULT '',
    highlight_value  VARCHAR(20)  NOT NULL DEFAULT '',
    highlight_label  VARCHAR(60)  NOT NULL DEFAULT '',
    is_featured      TINYINT(1)   NOT NULL DEFAULT 0,
    is_visible       TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order       SMALLINT     NOT NULL DEFAULT 0,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_projects_slug (slug),
    KEY ix_projects_visible_sort (is_visible, sort_order),
    CONSTRAINT fk_projects_category FOREIGN KEY (category_id)
        REFERENCES project_categories (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE technologies (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name  VARCHAR(50)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_technologies_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_technologies (
    project_id     INT UNSIGNED NOT NULL,
    technology_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (project_id, technology_id),
    CONSTRAINT fk_pt_project FOREIGN KEY (project_id)
        REFERENCES projects (id) ON DELETE CASCADE,
    CONSTRAINT fk_pt_technology FOREIGN KEY (technology_id)
        REFERENCES technologies (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- contact inbox ----------

CREATE TABLE messages (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(80)  NOT NULL,
    email       VARCHAR(160) NOT NULL,
    subject     VARCHAR(140) NOT NULL,
    message     TEXT         NOT NULL,
    ip_address  VARCHAR(45)  NOT NULL DEFAULT '',
    is_read     TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_messages_read_created (is_read, created_at),
    KEY ix_messages_ip_created (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- admin security ----------

CREATE TABLE login_attempts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_address    VARCHAR(45)  NOT NULL,
    username      VARCHAR(40)  NOT NULL DEFAULT '',
    was_success   TINYINT(1)   NOT NULL DEFAULT 0,
    attempted_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_login_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_log (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id     INT UNSIGNED NULL,
    action       VARCHAR(20)  NOT NULL,                   -- create | update | delete | login | logout ...
    entity       VARCHAR(40)  NOT NULL,
    entity_id    INT UNSIGNED NULL,
    description  VARCHAR(255) NOT NULL DEFAULT '',
    ip_address   VARCHAR(45)  NOT NULL DEFAULT '',
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_audit_created (created_at),
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id)
        REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
--  Sample records  (all content comes from Umer's resume and notes)
-- ============================================================
SET NAMES utf8mb4;

-- ---------- admin ----------
-- Credentials are handed over privately. To reset, run: php tools/set_admin_password.php
INSERT INTO admins (username, display_name, password_hash) VALUES
('admin', 'Umer Qureshi', '$2y$12$NSItLN6Em54.DM3vNKgRF.9CDBfQSzl/TirX5L15ztrdr3IBV8hsa');

-- ---------- site-wide copy ----------
INSERT INTO settings (setting_key, setting_value, label, input_type, sort_order) VALUES
('owner_name',    'Muhammad Umer Qureshi', 'Full name', 'text', 10),
('brand_name',    'Umer Qureshi', 'Short name (navigation, footer)', 'text', 20),
('role_title',    'Computer Systems Engineering student and official web developer at Mehran UET', 'Role line', 'text', 30),
('hero_headline', 'Software that stays up, built from the circuit board to the browser.', 'Home headline', 'text', 40),
('hero_intro',    'I maintain two live university websites, co-lead a student software studio called Voidium, and build everything from ESP32 firmware to operating-system simulators.', 'Home introduction', 'textarea', 50),
('about_body',    'Most of my work sits where hardware, operating systems and the web meet. I rebuilt my department''s website from scratch after a security compromise, designed its 25-table PostgreSQL schema, and still maintain it. I also look after the IICT portal, a PHP and MySQL system serving six or more departments.\n\nOutside coursework I build things to understand how they work: a C-based kernel simulator with a live dashboard, an offline network platform with its own TURN relay, an ESP32 monitor that reads ECG waveforms.\n\nI co-founded Voidium with fellow students to take on freelance web, AI and IoT work, and I lead its six-person team. Security is where I am heading next, with Security+, eJPT and OSCP on my study roadmap.', 'About text (blank line = new paragraph)', 'textarea', 60),
('location',      'Kotri, Sindh, Pakistan', 'Location', 'text', 70),
('email',         'umerq7743@gmail.com', 'Public email', 'email', 80),
('github_url',    'https://github.com/umerqureshi409', 'GitHub URL', 'url', 90),
('linkedin_url',  '', 'LinkedIn URL (hidden when empty)', 'url', 100),
('resume_path',   'assets/files/Muhammad-Umer-Qureshi-Resume.pdf', 'Resume file path', 'text', 110),
('availability',  'Open to internships, research and freelance projects', 'Availability line', 'text', 120),
('contact_intro', 'Tell me about the project, the problem or the role. I read every message and reply from my own inbox.', 'Contact page introduction', 'textarea', 130),
('footer_note',   'Written by hand in PHP, MySQL, Bootstrap and vanilla JavaScript.', 'Footer note', 'text', 140);

-- ---------- headline numbers ----------
INSERT INTO metrics (prefix, value_num, decimals, suffix, label, detail, is_visible, sort_order) VALUES
('',  3.70, 2, '',   'CGPA',                          'out of 4.00 at Mehran UET', 1, 10),
('',  2.00, 0, '',   'Live university sites',         'maintained as official developer', 1, 20),
('', 25.00, 0, '',   'Tables in one schema',          'the department CMS, across six modules', 1, 30),
('<', 2.00, 0, ' s', 'Public page loads',             'on a zero-cost hosting stack', 1, 40),
('',  6.00, 0, '',   'Developers on the Voidium team','led by me', 0, 50);

-- ---------- skills ----------
INSERT INTO skill_categories (id, name, blurb, sort_order) VALUES
(1, 'Languages',        'What I reach for first, and what I can still debug at 2 a.m.', 10),
(2, 'Frontend',         'Interfaces that are fast, accessible and hand-built.', 20),
(3, 'Backend',          'APIs, real-time services and server logic.', 30),
(4, 'Databases',        'Schema design and queries, from normalised to deliberately denormalised.', 40),
(5, 'DevOps and cloud', 'Getting code to production and keeping it there.', 50),
(6, 'Systems and AI',   'Closer to the kernel and the camera.', 60),
(7, 'IoT and hardware', 'Firmware, sensors and the buses between them.', 70),
(8, 'Security',         'Defences I have built into live systems.', 80),
(9, 'Learning next',    'The roadmap towards a security career.', 90);

INSERT INTO skills (category_id, name, proficiency, status, sort_order) VALUES
(1,'JavaScript',9,'core',10),(1,'Python',8,'core',20),(1,'TypeScript',8,'core',30),(1,'SQL',8,'core',40),
(1,'PHP',8,'core',50),(1,'C',7,'core',60),(1,'C++',7,'core',70),(1,'Java',6,'core',80),
(2,'HTML5 and CSS3',9,'core',10),(2,'Next.js 15',9,'core',20),(2,'React',8,'core',30),(2,'Tailwind CSS',9,'core',40),
(2,'Bootstrap 5',8,'core',50),(2,'Framer Motion',7,'core',60),
(3,'Next.js API routes',9,'core',10),(3,'Node.js and Express',8,'core',20),(3,'REST design',8,'core',30),
(3,'WebSocket',7,'core',40),(3,'Flask',6,'core',50),(3,'Spring Boot',5,'core',60),
(4,'PostgreSQL (Neon)',8,'core',10),(4,'MySQL',8,'core',20),(4,'Drizzle ORM',8,'core',30),(4,'Firebase',6,'core',40),(4,'MongoDB',5,'core',50),
(5,'Git and GitHub',8,'core',10),(5,'Vercel',8,'core',20),(5,'cPanel',7,'core',30),(5,'Docker',6,'core',40),
(5,'GitHub Actions',6,'core',50),(5,'DigitalOcean',5,'core',60),(5,'AWS',4,'core',70),(5,'Terraform',4,'core',80),
(6,'Linux /proc programming',7,'core',10),(6,'C shared libraries',7,'core',20),(6,'OpenCV',6,'core',30),(6,'Face recognition',6,'core',40),
(7,'ESP32 and ESP32-CAM',8,'core',10),(7,'Arduino',8,'core',20),(7,'ECG, SpO2 and temperature sensing',7,'core',30),(7,'I2C and SPI',7,'core',40),
(8,'Parameterised SQL',9,'core',10),(8,'JWT and session auth',8,'core',20),(8,'bcrypt password hashing',8,'core',30),
(8,'CSP headers',7,'core',40),(8,'reCAPTCHA v2',7,'core',50),(8,'WebRTC and ICE',6,'core',60),(8,'OWASP Top 10',6,'core',70),
(9,'Linux hardening',3,'learning',10),(9,'Networking for security',3,'learning',20),(9,'Python security tooling',3,'learning',30),(9,'Burp Suite',3,'learning',40);

-- ---------- education ----------
INSERT INTO education (id, kind, status, institution, title, start_date, end_date, grade_label, grade_value, description, sort_order) VALUES
(1,'degree','in_progress','Mehran University of Engineering and Technology, Jamshoro','Bachelor of Engineering, Computer Systems Engineering','2024-08-01',NULL,'CGPA','3.70 / 4.00','Four-year undergraduate programme covering systems, software and security. Several of my course projects, including the KernelViz operating-system simulator, were accepted as Complex Engineering Problem submissions.',10),
(2,'self_study','in_progress','Self-directed','Cybersecurity roadmap',NULL,NULL,'','','Linux hardening, networking, Python tooling, and web-application security with Burp Suite and the OWASP guides.',20),
(3,'certification','planned','CompTIA','Security+',NULL,NULL,'','','First certification on the roadmap: core security concepts and operations.',30),
(4,'certification','planned','INE','eJPT',NULL,NULL,'','','Practical junior penetration testing certification.',40),
(5,'certification','planned','OffSec','OSCP',NULL,NULL,'','','Long-term target: a hands-on penetration testing exam.',50);

INSERT INTO courses (education_id, title, sort_order) VALUES
(1,'Operating Systems',10),(1,'Database Management Systems',20),(1,'Software Security',30),(1,'Cloud Computing',40),
(1,'Computer Networks',50),(1,'Data Structures and Algorithms',60),(1,'Human-Computer Interaction',70);

-- ---------- experience ----------
INSERT INTO experience (role, organization, short_name, org_url, start_date, end_date, summary, highlights, sort_order) VALUES
('Official web developer', 'Institute of Information and Communication Technology, Mehran UET', 'IICT, Mehran UET', 'https://iict.muet.edu.pk', '2026-01-01', NULL,
 'Sole developer of the official IICT portal, which covers six or more departments.',
 'Rebuilt a legacy PHP and MySQL system and fixed ModSecurity import blocks, rogue .htaccess 500 errors and hard-coded path bugs on cPanel.\nOverhauled colour contrast for WCAG 2.1 and rebuilt the navbar with custom dropdowns, a mobile slide-in drawer and a programs accordion.\nMigrated DNS from cPanel to Vercel with A and CNAME records.', 10),
('Official web developer', 'Computer Systems Engineering Department, Mehran UET', 'CS Department, Mehran UET', 'https://cs.muet.edu.pk', '2025-12-01', NULL,
 'Commissioned by faculty to rebuild the department website after a security compromise.',
 'Designed a 25-table PostgreSQL schema across six modules and built the full admin CMS.\nShipped a security stack of bcrypt, JWT sessions, reCAPTCHA v2, CSP headers, IP lockout and an audit log on every admin change.\nServes students, faculty, alumni, industry and accreditation bodies daily, with page loads under two seconds.', 20),
('Co-founder and lead developer', 'Voidium, a student-led software studio', 'Voidium', '', '2025-01-01', NULL,
 'A studio of university students delivering freelance web, AI and IoT work.',
 'Lead a six-person team building open-source and commercial products across web, mobile and embedded.\nDelivered client sites, a hospital system and a distributor management system.', 30);

-- ---------- project categories ----------
INSERT INTO project_categories (id, name, slug, sort_order) VALUES
(1,'Web platforms','web',10),
(2,'Systems and security','systems',20),
(3,'IoT and embedded','iot',30),
(4,'AI and vision','ai',40),
(5,'Research','research',50);

-- ---------- projects ----------
INSERT INTO projects (id, slug, title, tagline, summary, details, category_id, status, year_label, repo_url, live_url, highlight_value, highlight_label, is_featured, sort_order) VALUES
(1,'cs-muet-website','CS Department Website',
 'The live CMS behind the Computer Systems Engineering department at Mehran UET.',
 'Rebuilt from scratch after a security compromise. It now serves students, faculty, alumni, industry and accreditation bodies every day.',
 'A 25-table PostgreSQL schema across six modules: FYP batches, announcements, timetables, events, gallery and industry linkages.\nA full admin CMS with twelve API modules, scoped announcement routing, soft deletes and atomic delete-plus-audit transactions.\nSecurity by design: bcrypt, JWT sessions, reCAPTCHA v2, CSP headers, a 15-minute IP lockout after repeated failures and an audit log on every admin change. Drizzle ORM keeps every query parameterised.\nRead-heavy tables use JSONB denormalisation to cut joins, while transactional and security tables stay in strict third normal form.\nRuns at zero monthly cost on Vercel and Neon, with page loads under two seconds and 99%+ uptime through exam-day traffic spikes.\nIncludes CS AI, a Gemini-powered assistant that answers department questions, and a department GPA calculator.',
 1,'production','2025 to now','','https://cs.muet.edu.pk','25','tables, six modules',1,10),
(2,'iict-portal','IICT Institute Portal',
 'A legacy PHP system rebuilt, secured and redesigned for six or more departments.',
 'The official portal for the Institute of Information and Communication Technology, with an admin CMS for every content type.',
 'Sole developer of the official portal: faculty profiles, research groups, publications, events, news, downloads and seminar registration, each with its own admin CMS.\nRole-based access for director, co-director, head of department, faculty and student accounts.\nHardening: session ID rotation against fixation, CSRF tokens on every state-changing form, rate limiting, input sanitisation, and legacy forms moved to prepared statements after a blind SQL injection path was found.\nFixed ModSecurity import blocks and a rogue .htaccess that caused 500 errors on cPanel, then migrated DNS from cPanel to Vercel.\nWCAG 2.1 colour contrast overhaul, plus a rebuilt navbar with custom dropdowns, a mobile slide-in drawer and a programs accordion.',
 1,'production','2026 to now','','https://iict.muet.edu.pk','6+','departments served',1,20),
(3,'hospital-management-system','Hospital Management System',
 'A role-based, offline-tolerant HMS for a private hospital in the Hyderabad, Jamshoro and Kotri region.',
 'Registration, appointments, billing, pharmacy stock and an asset register in one system, live with hospital staff.',
 'Covers patient registration, OPD and IPD, appointment scheduling, billing and refunds, medicines and inventory, a hospital asset register and a supplier debt ledger.\nRole-based access for admin, receptionist and store-keeper roles, enforced in both the interface and the API.\nJWT sessions in HttpOnly cookies, bcrypt at cost 12, Zod validation with cross-field rules and a full audit log on every change.\nOffline-first: actions taken without a connection queue in IndexedDB and sync on reconnect with idempotency keys, so nothing is lost or counted twice.\nConfigurable doctor revenue share, with every date and total handled in Pakistan Standard Time after a system-wide timezone audit.',
 1,'production','','','','20','tables, three staff roles',1,30),
(4,'kernelviz-os','KernelViz OS',
 'An operating-system simulator with a C core and a live Linux kernel dashboard.',
 'Course theory made visible: schedulers, memory allocation and deadlock detection, running beside real /proc data.',
 'The C core, built as a shared library, implements Round Robin and Priority schedulers, a First-Fit allocator with block coalescing, an inode-based virtual file system, pipes, message queues and DFS-based deadlock detection.\nA Python bridge merges the simulation with live /proc and /sys data through psutil and streams it over WebSocket at 1 Hz.\nA 10-tab browser dashboard with a Gantt chart, memory map, process kill table and real stats, drawn with plain DOM and Canvas.\nRuns in two modes: live plus simulation on Linux, real data only on Windows and macOS.\nSubmitted as the Complex Engineering Problem for Operating Systems, covering all nine accreditation characteristics.',
 2,'shipped','','','','10','dashboard tabs',1,40),
(5,'nexus-ecosystem','Nexus Ecosystem v2',
 'Offline collaboration over a local network: files, screen, voice and clipboard, with no internet.',
 'A zero-internet toolkit with its own relay server, built to make devices on one network work together.',
 'Transfers files up to 2 GB, shares screens, makes voice calls, syncs clipboards and sends messages across a LAN.\nAn embedded TURN relay (RFC 5766) fixes mDNS ICE failures on plain HTTP.\nUDP discovery on port 7524, six-digit PIN pairing and QR-code onboarding for phones.\nAutomatic TLS with graceful HTTP fallback, a PWA service worker for offline install and 48-hour file expiry with automatic cleanup.\nIncludes an Android companion app with its CI running on GitHub Actions.',
 2,'shipped','','','','2 GB','file transfers',0,50),
(6,'distributor-management-system','Distributor Management System',
 'An offline desktop system for a pharmaceutical distributor: invoices, stock, ledgers and claims.',
 'Replaces a legacy desktop program with a modern app that several PCs can share over a network.',
 'Covers purchase and sale invoices with returns, batch and expiry tracking, claims and bonus claims, ledgers, a cash book, a doctors module and monthly reports.\nRuns fully offline on Windows. Several PCs on one network share a single database through a Rust client-server layer, with remote access over Tailscale.\nBranded PDF invoices modelled on statutory pharmaceutical invoice formats, and an analytics dashboard with interactive charts.\nLicensing uses Ed25519-signed offline keys with optional online revocation, and the app updates itself through GitHub Releases.',
 1,'shipped','','','','Ed25519','signed offline licences',0,60),
(7,'meditrack','MediTrack',
 'A pocket-sized patient monitor on an ESP32 that analyses ECG on the device.',
 'Heart rhythm, oxygen saturation and temperature on one board that costs about 6,000 PKR to build.',
 'Sensors: AD8232 ECG, a MAX3010x pulse oximeter, DS18B20 body temperature and a DHT22 for room conditions, read over analog, I2C and OneWire.\nOn-device R-R interval analysis classifies rhythm as normal sinus, tachycardia, bradycardia, irregular or arrhythmia.\nFour alert tiers (normal, warning, critical, emergency) drive an LED and buzzer, escalating on cardiac arrest detection.\nThe ESP32 serves its own responsive dashboard over WiFi with a JSON API, and logs history to SPIFFS or SD.\nTotal build cost is about 6,000 PKR, roughly 21 USD.',
 3,'shipped','2024','https://github.com/umerqureshi409/MediTrack','','200 Hz','ECG sampling',0,70),
(8,'khidmatgar','KhidmatGar',
 'A crew of AI agents that books home services in Urdu, Roman Urdu and English.',
 'Built for the #AISeekho2026 Google Antigravity Hackathon to automate service bookings in Pakistan''s informal economy.',
 'Hackathon entry for Challenge 2: an AI service orchestrator for the informal economy, covering technicians, electricians, plumbers and similar trades.\nFive agents, each following observe, reason, decide, act with full trace logging. ZARA parses intent and language, KHOJI finds and scores providers, MUKHTAR decides and books, YAKEEN follows up, HIFAZAT recovers from errors.\nProvider scoring weighs distance, rating, availability, response rate and verification.\nFastAPI backend, Gemini 2.5 for reasoning, Firestore, the Google Maps Places API and a Flutter app, orchestrated on Google Antigravity.',
 4,'prototype','2026','','','5','cooperating agents',0,80),
(9,'face-attendance','Face Detection Attendance',
 'Attendance by face recognition, with a review portal and an ESP32-CAM variant.',
 'Marks who is present from a camera feed and writes timestamped records anyone can audit.',
 'Detects faces with Haar cascades and matches encodings with the face_recognition library.\nWrites timestamped CSV records, and a Flask portal lets staff review them.\nA hardware variant moves the camera to an ESP32-CAM for low-cost deployment.',
 4,'shipped','','','','','',0,90),
(10,'chatrix','Chatrix (U-Chat)',
 'A real-time chat platform with calls, an AI voice diary and Google sign-in.',
 'Text, voice and video in one app, synced live through Firestore.',
 'Real-time chat with text, voice and video calls through the Agora SDK.\nAn AI voice diary, push notifications and Google sign-in.\nFirebase Firestore keeps every client in sync.',
 1,'shipped','','','','','',0,100),
(11,'adaptive-bloom-trie','Adaptive Bloom Trie',
 'A hybrid data structure for catching phishing URLs in under a millisecond.',
 'Research into fast URL screening that fits on resource-constrained and embedded devices.',
 'Combines Bloom filter pre-screening with a compressed Trie for sub-millisecond lookups.\nDesigned for resource-constrained and embedded environments, written in Java.\nOngoing work, which also ties into my security study roadmap.',
 5,'research','Ongoing','','','< 1 ms','URL lookup',0,110),
(12,'pharma-marketing-site','Pharma Marketing Company Website',
 'A corporate site and CMS for a nutraceutical company, plus a purchase, sales and inventory module.',
 'A Voidium client project: catalogue, leadership and distributors on the public side, operations tooling behind the login.',
 'Product catalogue across six health categories, leadership profiles, a distributor page and a quality and compliance section.\nAn admin CMS with file upload in every section, using a repository as the CDN.\nExtended with a purchase, sales and inventory module covering companies, distributors, claims, expenses, doctor promotions and monthly reports.\nDelivered through Voidium.',
 1,'production','','','','','',0,120),
(13,'blockchain-programme-platform','Blockchain Programme Platform',
 'The official site for a government-backed blockchain training programme, with live seat counts.',
 'Applicants check eligibility, watch the deadline count down and see seats left, while staff edit everything from a dashboard.',
 'A real-time countdown to registration deadlines, synced with an admin-editable backend.\nA multi-step admissions and eligibility widget with live seat availability.\nA brochure and media gallery, and an admin dashboard for staff to update seats, deadlines and content.\nBuilt for a programme run jointly with the university and credited in-app through a developer showcase.',
 1,'production','','','','','',0,130),
(14,'creative-studio-site','Creative Studio Website',
 'A motion-driven site for a design and marketing studio.',
 'A bold agency identity with an animated hero and scroll-triggered reveals.',
 'Showcases services from UI/UX and video editing to Meta Ads, Shopify and social media management.\nIncludes a portfolio section and a motion-led interface built for a creative-agency brand.',
 1,'shipped','','','','','',0,140),
(15,'voidium-platform','Voidium Platform',
 'The studio''s own web platform, with editable pages, branded PDFs and managed auth.',
 'The home of Voidium online, taken through a full production-readiness pass.',
 'A fully editable About page managed through an admin CMS.\nAuthentication migrated to Neon Auth, a managed BetterAuth service.\nBranded PDF generators for invoices, receipts and licence certificates.\nA production-readiness overhaul that replaced placeholder content with real information.',
 1,'in_development','2026','','','','',0,150),
(16,'leafguard','LeafGuard',
 'An ESP32-CAM leaf disease detector paired with a field condition monitor.',
 'A team project for Microprocessor and Interfacing Techniques, aimed at a real farming problem rather than a demo.',
 'An ESP32-CAM detects pests and diseases on leaves using a model trained on public datasets.\nAn ESP32 DevKit monitors soil, air and leaf temperature and raises a manual watering alarm.\nBuilt with teammates and still in development.',
 3,'in_development','2026','','','','',0,160);

-- ---------- technologies ----------
INSERT INTO technologies (name) VALUES
('Next.js'),('React'),('TypeScript'),('Drizzle ORM'),('PostgreSQL'),('Neon'),('Vercel'),('Tailwind CSS'),('Gemini API'),
('PHP'),('MySQL'),('JavaScript'),('CSS3'),('cPanel'),('Zod'),('IndexedDB'),
('C'),('Python'),('WebSocket'),('Canvas'),('psutil'),('ctypes'),
('Node.js'),('Express'),('WebRTC'),('TURN'),('PWA'),
('Tauri'),('Rust'),('SQLite'),('Axum'),('Recharts'),
('ESP32'),('C++'),('Arduino'),('Chart.js'),('I2C'),('ESP32-CAM'),
('FastAPI'),('Firebase'),('Flutter'),('Google Maps API'),
('OpenCV'),('Flask'),('Agora SDK'),('Google OAuth'),
('Java'),('Bloom filter'),('Trie'),
('TanStack Start'),('Radix UI'),('Vite'),('Framer Motion'),('Neon Auth'),('Machine learning');

-- project <-> technology links (one INSERT per project, resolved by name)
INSERT INTO project_technologies (project_id, technology_id)
SELECT p.id, t.id FROM projects p JOIN technologies t ON
 (p.slug='cs-muet-website' AND t.name IN ('Next.js','React','TypeScript','Drizzle ORM','PostgreSQL','Neon','Vercel','Tailwind CSS','Gemini API'))
 OR (p.slug='iict-portal' AND t.name IN ('PHP','MySQL','JavaScript','CSS3','cPanel'))
 OR (p.slug='hospital-management-system' AND t.name IN ('Next.js','TypeScript','Drizzle ORM','PostgreSQL','Neon','Vercel','Tailwind CSS','Zod','IndexedDB'))
 OR (p.slug='kernelviz-os' AND t.name IN ('C','Python','WebSocket','Canvas','psutil','ctypes','JavaScript'))
 OR (p.slug='nexus-ecosystem' AND t.name IN ('Node.js','Express','WebSocket','WebRTC','TURN','PWA','JavaScript'))
 OR (p.slug='distributor-management-system' AND t.name IN ('Tauri','Rust','SQLite','Axum','React','TypeScript','Recharts'))
 OR (p.slug='meditrack' AND t.name IN ('ESP32','C++','Arduino','WebSocket','Chart.js','I2C'))
 OR (p.slug='khidmatgar' AND t.name IN ('FastAPI','Python','Gemini API','Firebase','Flutter','Google Maps API'))
 OR (p.slug='face-attendance' AND t.name IN ('Python','OpenCV','Flask','ESP32-CAM'))
 OR (p.slug='chatrix' AND t.name IN ('Next.js','TypeScript','Firebase','Agora SDK','Google OAuth'))
 OR (p.slug='adaptive-bloom-trie' AND t.name IN ('Java','Bloom filter','Trie'))
 OR (p.slug='pharma-marketing-site' AND t.name IN ('TanStack Start','PostgreSQL','Neon','Tailwind CSS','Radix UI','TypeScript'))
 OR (p.slug='blockchain-programme-platform' AND t.name IN ('React','TypeScript','Vite','Neon','PostgreSQL','Vercel'))
 OR (p.slug='creative-studio-site' AND t.name IN ('React','TypeScript','Vite','Tailwind CSS','Framer Motion','Radix UI'))
 OR (p.slug='voidium-platform' AND t.name IN ('Neon Auth','PostgreSQL'))
 OR (p.slug='leafguard' AND t.name IN ('ESP32-CAM','ESP32','Arduino','Machine learning'));
