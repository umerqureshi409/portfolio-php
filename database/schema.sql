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
