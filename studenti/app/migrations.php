<?php
/**
 * Úpravy databáze mezi verzemi. Spouštějí se samy při otevření administrace,
 * když je verze databáze (settings.db_version) nižší než verze systému.
 * Klíč = verze, ve které úprava přibyla; hodnota = seznam SQL příkazů.
 */
return [
    '1.62.0' => ["ALTER TABLE vy_lessons ADD COLUMN quick TINYINT(1) NOT NULL DEFAULT 0", "UPDATE vy_lessons SET quick = 1, hidden = 1 WHERE title LIKE '🔴 Živě:%'"],
    '1.60.0' => ["ALTER TABLE vy_runs ADD COLUMN livep VARCHAR(40) NULL"],
    '1.59.0' => ["ALTER TABLE vy_lessons ADD COLUMN res_ids VARCHAR(1000) NULL"],
    '1.57.0' => [
        "ALTER TABLE concept_maps MODIFY subject_id INT UNSIGNED NULL",
        "CREATE TABLE IF NOT EXISTS collab_boards (   id INT UNSIGNED NOT NULL AUTO_INCREMENT,   kind VARCHAR(8) NOT NULL,   subject_id INT UNSIGNED NULL,   run_id INT UNSIGNED NULL,   step_id INT UNSIGNED NULL,   locked TINYINT(1) NOT NULL DEFAULT 0,   seq INT UNSIGNED NOT NULL DEFAULT 0,   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   PRIMARY KEY (id),   KEY subj (subject_id, kind),   KEY run (run_id, step_id) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS collab_items (   id INT UNSIGNED NOT NULL AUTO_INCREMENT,   board_id INT UNSIGNED NOT NULL,   seq INT UNSIGNED NOT NULL DEFAULT 0,   kind VARCHAR(8) NOT NULL,   data MEDIUMTEXT NOT NULL,   author VARCHAR(60) NULL,   owner CHAR(32) NOT NULL,   likes INT NOT NULL DEFAULT 0,   deleted TINYINT(1) NOT NULL DEFAULT 0,   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   PRIMARY KEY (id),   KEY bs (board_id, seq),   KEY own (board_id, owner, created_at) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS collab_likes (   item_id INT UNSIGNED NOT NULL,   owner CHAR(32) NOT NULL,   PRIMARY KEY (item_id, owner) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    '1.55.0' => [
        "ALTER TABLE vy_lessons ADD COLUMN pres_ids VARCHAR(255) NULL",
    ],
    '1.53.0' => [
        "ALTER TABLE presentations ADD COLUMN transition VARCHAR(12) NULL",
    ],
    '1.52.0' => [
        "CREATE TABLE IF NOT EXISTS subject_notes (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   subject_id INT UNSIGNED NOT NULL,   title VARCHAR(200) NOT NULL DEFAULT '',   body TEXT NULL,   url VARCHAR(1000) NULL,   color VARCHAR(12) NOT NULL DEFAULT 'yellow',   pinned TINYINT(1) NOT NULL DEFAULT 0,   sort INT NOT NULL DEFAULT 0,   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   updated_at DATETIME NULL,   KEY subj (subject_id, sort),   FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        // nástěnka hned za Lekce (nebo na začátek)
        "UPDATE subjects SET sections = CONCAT('board,', sections) WHERE FIND_IN_SET('board', sections) = 0",
    ],
    '1.51.0' => [
        "ALTER TABLE vy_lessons ADD COLUMN subject_id INT UNSIGNED NULL AFTER id",
        "ALTER TABLE vy_lessons ADD KEY k_subject (subject_id)",
    ],
    '1.50.0' => [
        "CREATE TABLE IF NOT EXISTS subject_learners (   subject_id INT UNSIGNED NOT NULL,   chat_user_id INT UNSIGNED NOT NULL,   first_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   last_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   PRIMARY KEY (subject_id, chat_user_id),   FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        // dosavadní studenti: kdo je teď na stránce, psal do chatu nebo se ptal
        "INSERT IGNORE INTO subject_learners (subject_id, chat_user_id, first_at, last_at) SELECT subject_id, chat_user_id, last_activity, last_activity FROM presence",
        "INSERT IGNORE INTO subject_learners (subject_id, chat_user_id, first_at, last_at) SELECT m.subject_id, m.chat_user_id, MIN(m.created_at), MAX(m.created_at) FROM chat_messages m JOIN subjects s ON s.id = m.subject_id WHERE m.chat_user_id IS NOT NULL GROUP BY m.subject_id, m.chat_user_id",
        "INSERT IGNORE INTO subject_learners (subject_id, chat_user_id, first_at, last_at) SELECT q.subject_id, q.chat_user_id, MIN(q.created_at), MAX(q.created_at) FROM subject_questions q WHERE q.chat_user_id IS NOT NULL GROUP BY q.subject_id, q.chat_user_id",
    ],
    '1.49.1' => [
        // nová úvodní ilustrace (klidnější); původní se zálohuje a jde ji vrátit v Nastavení
        function () {
            $new = 'site/hero-2026.webp';
            $cur = (string) (setting('hero_image', 'site/hero.webp') ?: 'site/hero.webp');
            if ($cur === $new) return;
            Upload::dir('site');
            if (is_file(STORAGE . '/' . $cur) && !setting('hero_image_backup')) {
                $bak = 'site/hero-puvodni-' . date('Ymd') . '.' . pathinfo($cur, PATHINFO_EXTENSION);
                if (copy(STORAGE . '/' . $cur, STORAGE . '/' . $bak)) set_setting('hero_image_backup', $bak);
            }
            if (!is_file(STORAGE . '/' . $new) && !copy(ROOT . '/assets/img/hero-2026.webp', STORAGE . '/' . $new)) return;
            set_setting('hero_image', $new);
        },
    ],
    '1.49.0' => [
        "CREATE TABLE IF NOT EXISTS subject_ratings (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   subject_id INT UNSIGNED NOT NULL,   voter CHAR(64) NOT NULL,   stars TINYINT UNSIGNED NOT NULL,   good TEXT NULL,   improve TEXT NULL,   hidden TINYINT(1) NOT NULL DEFAULT 0,   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   updated_at DATETIME NULL,   UNIQUE KEY subj_voter (subject_id, voter),   FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "UPDATE subjects SET sections = REPLACE(CONCAT(',', sections, ','), ',chat,', ',rating,chat,') WHERE FIND_IN_SET('rating', sections) = 0 AND FIND_IN_SET('chat', sections) > 0",
        "UPDATE subjects SET sections = TRIM(BOTH ',' FROM sections)",
        "UPDATE subjects SET sections = CONCAT(sections, ',rating') WHERE FIND_IN_SET('rating', sections) = 0",
    ],
    '1.45.0' => [
        "CREATE TABLE IF NOT EXISTS subject_questions (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   subject_id INT UNSIGNED NOT NULL,   chat_user_id INT UNSIGNED NULL,   nick VARCHAR(40) NULL,   text VARCHAR(1000) NOT NULL,   answer TEXT NULL,   status VARCHAR(10) NOT NULL DEFAULT 'new',   pinned TINYINT(1) NOT NULL DEFAULT 0,   votes INT NOT NULL DEFAULT 0,   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   answered_at DATETIME NULL,   KEY subj (subject_id, status),   FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS subject_qvotes (   question_id INT UNSIGNED NOT NULL,   chat_user_id INT UNSIGNED NOT NULL,   PRIMARY KEY (question_id, chat_user_id),   FOREIGN KEY (question_id) REFERENCES subject_questions(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "UPDATE subjects SET sections = REPLACE(CONCAT(',', sections, ','), ',chat,', ',qa,chat,') WHERE FIND_IN_SET('qa', sections) = 0 AND FIND_IN_SET('chat', sections) > 0",
        "UPDATE subjects SET sections = TRIM(BOTH ',' FROM sections)",
        "UPDATE subjects SET sections = CONCAT(sections, ',qa') WHERE FIND_IN_SET('qa', sections) = 0",
    ],
    '1.44.0' => ["ALTER TABLE vy_questions ADD COLUMN answer TEXT NULL"],
    '1.43.0' => ["ALTER TABLE vy_lessons ADD COLUMN code CHAR(6) NULL"],
    '1.38.0' => ["ALTER TABLE vy_lessons ADD COLUMN token VARCHAR(12) NULL"],
    '1.37.0' => ["CREATE TABLE IF NOT EXISTS vy_seen (   run_id INT UNSIGNED NOT NULL,   voter CHAR(16) NOT NULL,   seen_at DATETIME NOT NULL,   PRIMARY KEY (run_id, voter),   FOREIGN KEY (run_id) REFERENCES vy_runs(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"],
    '1.36.0' => [
        "CREATE TABLE IF NOT EXISTS vy_questions (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   run_id INT UNSIGNED NOT NULL,   voter CHAR(16) NOT NULL,   nick VARCHAR(40) NULL,   text VARCHAR(500) NOT NULL,   votes INT NOT NULL DEFAULT 0,   status VARCHAR(10) NOT NULL DEFAULT 'new',   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   KEY run (run_id),   FOREIGN KEY (run_id) REFERENCES vy_runs(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS vy_qvotes (   question_id INT UNSIGNED NOT NULL,   voter CHAR(16) NOT NULL,   PRIMARY KEY (question_id, voter),   FOREIGN KEY (question_id) REFERENCES vy_questions(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "ALTER TABLE vy_lessons ADD COLUMN qa TINYINT(1) NOT NULL DEFAULT 1",
        "ALTER TABLE vy_runs ADD COLUMN q_shown INT UNSIGNED NULL",
        "ALTER TABLE vy_runs ADD COLUMN paused TINYINT(1) NOT NULL DEFAULT 0",
    ],
    '1.34.0' => [
        "ALTER TABLE subjects ADD COLUMN notice TEXT NULL",
        "ALTER TABLE subjects ADD COLUMN notice_until DATETIME NULL",
    ],
    '1.33.0' => [
        "CREATE TABLE IF NOT EXISTS vy_lessons (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   title VARCHAR(200) NOT NULL,   note TEXT NULL,   own_pres_id INT UNSIGNED NULL,   hidden TINYINT(1) NOT NULL DEFAULT 0,   sort INT NOT NULL DEFAULT 0,   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   updated_at DATETIME NULL ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS vy_steps (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   lesson_id INT UNSIGNED NOT NULL,   sort INT NOT NULL DEFAULT 0,   type VARCHAR(20) NOT NULL,   data MEDIUMTEXT NULL,   FOREIGN KEY (lesson_id) REFERENCES vy_lessons(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS vy_runs (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   lesson_id INT UNSIGNED NOT NULL,   code CHAR(6) NOT NULL,   step_id INT UNSIGNED NULL,   sub INT NOT NULL DEFAULT 0,   phase VARCHAR(10) NOT NULL DEFAULT 'open',   revealed TINYINT(1) NOT NULL DEFAULT 0,   show_results TINYINT(1) NOT NULL DEFAULT 0,   ver INT UNSIGNED NOT NULL DEFAULT 0,   started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   ended_at DATETIME NULL,   KEY code (code),   FOREIGN KEY (lesson_id) REFERENCES vy_lessons(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS vy_responses (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   run_id INT UNSIGNED NOT NULL,   step_id INT UNSIGNED NOT NULL,   voter CHAR(16) NOT NULL,   nick VARCHAR(40) NULL,   answer TEXT NULL,   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   UNIQUE KEY one_vote (run_id, step_id, voter),   FOREIGN KEY (run_id) REFERENCES vy_runs(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    '1.2.0' => ["ALTER TABLE subjects ADD COLUMN enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER status"],
    '1.5.0' => [
        "ALTER TABLE videos ADD COLUMN category VARCHAR(20) NOT NULL DEFAULT 'other' AFTER subject_id",
        "ALTER TABLE links ADD COLUMN category VARCHAR(20) NOT NULL DEFAULT 'web' AFTER subject_id",
        "ALTER TABLE subjects ADD COLUMN syllabus MEDIUMTEXT NULL AFTER description",
        "CREATE TABLE IF NOT EXISTS outcomes (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, subject_id INT UNSIGNED NOT NULL, topic VARCHAR(200) NULL, text VARCHAR(600) NOT NULL, link VARCHAR(500) NULL, sort INT NOT NULL DEFAULT 0, FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "UPDATE subjects SET sections = IF(FIND_IN_SET('chat', sections), REPLACE(sections, 'chat', 'syllabus,outcomes,chat'), CONCAT(sections, ',syllabus,outcomes')) WHERE sections NOT LIKE '%syllabus%'",
        "UPDATE links SET category = 'download' WHERE url REGEXP '\\\\.(pdf|docx?|pptx?|xlsx?|odt|odp|ods|zip)([?#].*)?$'",
    ],
    '1.8.0' => [
        "ALTER TABLE materials ADD COLUMN category VARCHAR(20) NOT NULL DEFAULT 'other' AFTER subject_id",
        "ALTER TABLE materials ADD COLUMN url VARCHAR(500) NULL AFTER file",
        "ALTER TABLE materials ADD COLUMN thumb VARCHAR(255) NULL AFTER url",
    ],
    '1.9.0' => [
        "CREATE TABLE IF NOT EXISTS lessons (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   subject_id INT UNSIGNED NOT NULL,   title VARCHAR(200) NOT NULL,   intro MEDIUMTEXT NULL,   published TINYINT(1) NOT NULL DEFAULT 1,   sort INT NOT NULL DEFAULT 0,   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS lesson_items (   id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,   lesson_id INT UNSIGNED NOT NULL,   type VARCHAR(20) NOT NULL,   ref_id INT UNSIGNED NULL,   title VARCHAR(200) NULL,   body MEDIUMTEXT NULL,   sort INT NOT NULL DEFAULT 0,   FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "UPDATE subjects SET sections = CONCAT('lessons,', sections) WHERE sections NOT LIKE '%lessons%'",
        "ALTER TABLE subject_presentation ADD COLUMN hidden TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE subject_presentation ADD COLUMN visible_from DATETIME NULL",
        "ALTER TABLE videos ADD COLUMN hidden TINYINT(1) NOT NULL DEFAULT 0",
        "ALTER TABLE videos ADD COLUMN visible_from DATETIME NULL",
        "ALTER TABLE presentations ADD COLUMN cover_slide_id INT UNSIGNED NULL",
    ],
    '1.9.1' => ["ALTER TABLE materials MODIFY category VARCHAR(160) NOT NULL DEFAULT 'other'"],
    '1.30.0' => ["ALTER TABLE shares ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1"],
    '1.28.0' => [
        "ALTER TABLE questions MODIFY type ENUM('single','multi','truefalse','text','ai','sort') NOT NULL DEFAULT 'single'",
        "ALTER TABLE questions ADD COLUMN cats TEXT NULL",
    ],
    '1.27.0' => [
        "ALTER TABLE questions MODIFY type ENUM('single','multi','truefalse','text','ai') NOT NULL DEFAULT 'single'",
        "ALTER TABLE questions ADD COLUMN rubric TEXT NULL",
    ],
    '1.26.0' => ["ALTER TABLE subjects MODIFY teams_webhook TEXT NULL"],
    '1.23.0' => [
        "ALTER TABLE subjects ADD COLUMN teams_webhook VARCHAR(700) NULL",
        "ALTER TABLE subjects ADD COLUMN teams_events VARCHAR(100) NULL",
        "ALTER TABLE subjects ADD COLUMN teams_base VARCHAR(255) NULL",
        "CREATE TABLE IF NOT EXISTS teams_sent (   subject_id INT UNSIGNED NOT NULL,   kind VARCHAR(20) NOT NULL,   ref_id INT UNSIGNED NOT NULL,   sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,   PRIMARY KEY (subject_id, kind, ref_id) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    '1.21.0' => ["ALTER TABLE subjects ADD COLUMN welcome MEDIUMTEXT NULL"],
    '1.19.0' => ["ALTER TABLE lessons ADD COLUMN welcome MEDIUMTEXT NULL"],
    '1.15.0' => ["ALTER TABLE slides ADD COLUMN audio_timing MEDIUMTEXT NULL"],
    '1.14.0' => [
        "ALTER TABLE questions ADD COLUMN image VARCHAR(255) NULL",
        "ALTER TABLE answers ADD COLUMN image VARCHAR(255) NULL",
        "ALTER TABLE answers MODIFY text VARCHAR(500) NOT NULL DEFAULT ''",
    ],
    '1.12.0' => ["ALTER TABLE lesson_items ADD COLUMN featured TINYINT(1) NOT NULL DEFAULT 0"],
    '1.10.0' => ["CREATE TABLE IF NOT EXISTS subject_material (   subject_id INT UNSIGNED NOT NULL,   material_id INT UNSIGNED NOT NULL,   sort INT NOT NULL DEFAULT 0,   PRIMARY KEY (subject_id, material_id),   FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,   FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"],
    // nové ilustrace předmětů (opravené displeje) – nahradí jen původní výchozí obrázky, vlastní nahrané nechá být
    '1.5.2' => [function () {
        $old = ['medialni-vychova.webp' => '4eece3ca8a4ae55b4328f54aaa41b4d6', 'rizika-internetove-komunikace.webp' => '5a482f4a1a9089cf96cc34f0d9a87ecf', 'umela-inteligence.webp' => 'd2198a262fee093c8040ed2acc1508c6'];
        foreach ($old as $f => $md5) {
            $new = ROOT . '/assets/img/subjects/' . $f;
            if (!is_file($new)) continue;
            foreach (Db::all('SELECT id, image FROM subjects WHERE image IS NOT NULL') as $s) {
                $p = STORAGE . '/' . $s['image'];
                if (is_file($p) && md5_file($p) === $md5) {
                    $rel = 'subjects/' . pathinfo($f, PATHINFO_FILENAME) . '-2.webp'; // nový název = prohlížeče nevezmou starý obrázek z mezipaměti
                    if (@copy($new, STORAGE . '/' . $rel)) Db::q('UPDATE subjects SET image = ? WHERE id = ?', [$rel, $s['id']]);
                }
            }
        }
    }],
];
