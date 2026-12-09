<?php
/**
 * Instalátor: vytvoří konfiguraci, tabulky, účet správce a výchozí předměty.
 * Po dokončení se zamkne (soubor storage/installed.lock). Pro jistotu složku install/ po instalaci smažte.
 */
declare(strict_types=1);
define('INSTALLING', true);
$root = dirname(__DIR__);
$lock = $root . '/storage/installed.lock';
$cfgFile = $root . '/app/config.php';
$outerCfg = dirname($root) . '/studenti-config.php';

require $root . '/app/lib/Db.php';

function h($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

$errors = []; $done = false; $checks = [];
$checks['PHP 8.0 nebo novější (běží ' . PHP_VERSION . ')'] = version_compare(PHP_VERSION, '8.0.0', '>=');
foreach (['pdo_mysql', 'zip', 'dom', 'gd', 'mbstring', 'fileinfo', 'curl', 'json'] as $ext) $checks['rozšíření ' . $ext] = extension_loaded($ext);
$checks['GD umí WebP'] = function_exists('imagewebp');
$checks['zápis do storage/'] = is_dir($root . '/storage') ? is_writable($root . '/storage') : @mkdir($root . '/storage', 0775, true);
$checks['zápis do app/ (konfigurace)'] = is_writable($root . '/app') || is_file($cfgFile) || is_file($outerCfg);
$checks['upload_max_filesize ≥ 64 MB (je ' . ini_get('upload_max_filesize') . ')'] = (int) ini_get('upload_max_filesize') >= 64 || stripos(ini_get('upload_max_filesize'), 'G') !== false;

if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    $errors[] = 'Aplikace potřebuje PHP 8.0 nebo novější (běží ' . PHP_VERSION . '). Přepněte prosím verzi PHP u hostingu – doporučujeme 8.2 nebo 8.3.';
}

if (is_file($lock)) {
    $done = true;
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
    $db = ['host' => trim($_POST['db_host'] ?? 'localhost'), 'name' => trim($_POST['db_name'] ?? ''), 'user' => trim($_POST['db_user'] ?? ''), 'pass' => (string) ($_POST['db_pass'] ?? ''), 'prefix' => strtolower(preg_replace('~[^A-Za-z0-9_]~', '', (string) ($_POST['db_prefix'] ?? '')))];
    $email = trim($_POST['email'] ?? ''); $pass = (string) ($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Zadejte platný e-mail správce.';
    if (mb_strlen($pass) < 10) $errors[] = 'Heslo správce musí mít aspoň 10 znaků.';
    if (!$errors) {
        try {
            $dsn = 'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=utf8mb4';
            $pdo = new PrefixPdo($dsn, $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->prefix = $db['prefix'];
            // sdílená databáze: tabulka se stejným názvem, ale od jiného systému → instalace by se s ní pomíchala
            $have = array_map('strval', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
            $clash = [];
            foreach (['settings' => ['k', 'v'], 'admins' => ['email', 'password_hash'], 'subjects' => ['slug', 'sections'], 'tests' => ['subject_id', 'pick_count'], 'materials' => ['subject_id', 'orig_name'], 'links' => ['subject_id', 'url'], 'videos' => ['subject_id', 'provider'], 'events' => ['type'], 'presence' => ['chat_user_id', 'subject_id'], 'questions' => ['test_id'], 'answers' => ['question_id'], 'shares' => ['token', 'object_type']] as $t => $need) {
                $full = $db['prefix'] . $t;
                if (!in_array($full, $have, true)) continue;
                $cols = array_column($pdo->query('SHOW COLUMNS FROM `' . $full . '`')->fetchAll(PDO::FETCH_ASSOC), 'Field');
                if (array_diff($need, $cols)) $clash[] = $full;
            }
            if ($clash) throw new RuntimeException('V databázi už jsou tabulky jiného systému se stejnými názvy (' . implode(', ', $clash) . '). Vyplňte jinou předponu tabulek, např. „pst_“, nebo použijte samostatnou databázi.');
            $sql = file_get_contents(__DIR__ . '/schema.sql');
            foreach (array_filter(array_map('trim', preg_split('~;\s*\n~', preg_replace('~^--.*$~m', '', $sql)))) as $stmt) $pdo->exec($stmt);
            $cfg = [
                'db' => ['dsn' => $dsn, 'user' => $db['user'], 'pass' => $db['pass'], 'prefix' => $db['prefix']],
                'secret' => bin2hex(random_bytes(32)),
                'openai_key' => trim($_POST['openai_key'] ?? ''),
                'elevenlabs_key' => trim($_POST['elevenlabs_key'] ?? ''),
                'debug' => false,
            ];
            $php = "<?php\n// Pro studenty – konfigurace. NIKOMU NEPOSÍLEJTE (obsahuje hesla a klíče).\nreturn " . var_export($cfg, true) . ";\n";
            $target = !empty($_POST['outer']) && is_writable(dirname($root)) ? $outerCfg : $cfgFile;
            if (file_put_contents($target, $php) === false) throw new RuntimeException('Nepodařilo se zapsat konfiguraci do ' . $target);
            @chmod($target, 0640);
            // správce
            $st = $pdo->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)');
            $st->execute([trim($_POST['name'] ?? 'Kamil Kopecký') ?: 'Kamil Kopecký', $email, password_hash($pass, PASSWORD_DEFAULT)]);
            // výchozí obsah
            if (!empty($_POST['seed']) && !(int) $pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn()) require __DIR__ . '/seed.php';
            elseif (!is_dir($root . '/storage/site')) { @mkdir($root . '/storage/site', 0775, true); foreach (['hero.webp', 'kamil-kopecky.webp'] as $f) @copy(__DIR__ . '/seed/' . $f, $root . '/storage/site/' . $f); }
            // vstupní kód pro letošní akademický rok
            if (trim($_POST['code'] ?? '') !== '') {
                $y = (int) date('Y'); if ((int) date('n') < 9) $y--;
                $pdo->prepare('INSERT INTO access_codes (subject_id, code, valid_from, valid_to) VALUES (NULL, ?, ?, ?)')->execute([trim($_POST['code']), "$y-09-01", ($y + 1) . '-09-01']);
            }
            foreach (['storage/pres', 'storage/materials', 'storage/subjects', 'storage/videos', 'storage/site'] as $d) @mkdir($root . '/' . $d, 0775, true);
            file_put_contents($root . '/storage/.htaccess', "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
            $pdo->prepare("INSERT INTO settings (k, v) VALUES ('db_version', ?) ON DUPLICATE KEY UPDATE v = VALUES(v)")->execute([trim((string) @file_get_contents($root . '/VERSION')) ?: '1.0.0']);
            file_put_contents($lock, date('c'));
            $done = true;
        } catch (Throwable $e) {
            $errors[] = 'Instalace selhala: ' . $e->getMessage();
        }
    }
}
?><!doctype html>
<html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Instalace · Pro studenty</title>
<link rel="stylesheet" href="../assets/css/app.css"><link rel="stylesheet" href="../assets/css/admin.css"><meta name="robots" content="noindex"></head>
<body><div class="top" style="min-height:100vh;padding:40px 16px">
<div class="gate" style="max-width:720px;margin:0 auto;color:var(--text)">
  <h1 style="font-size:26px">Instalace – Pro studenty <span class="pill">verze <?= h(trim((string) @file_get_contents($root . '/VERSION'))) ?></span></h1>
  <?php if ($done): ?>
    <div class="alert alert-ok">Hotovo! Systém je nainstalovaný.</div>
    <p>Teď <b>smažte složku <code>install/</code></b> ze serveru (instalátor je zamčený, ale je to bezpečnější).</p>
    <p style="display:flex;gap:10px;flex-wrap:wrap"><a class="btn btn-sun" href="../admin/login">Přihlásit se do administrace</a><a class="btn btn-ghost" href="../">Zobrazit web</a></p>
  <?php else: ?>
    <table class="tbl"><?php foreach ($checks as $k => $ok): ?><tr><td><?= h($k) ?></td><td><?= $ok ? '<span class="pill pill-mint">OK</span>' : '<span class="pill pill-coral">chybí</span>' ?></td></tr><?php endforeach; ?></table>
    <?php foreach ($errors as $e): ?><div class="alert alert-err"><?= h($e) ?></div><?php endforeach; ?>
    <form method="post" style="display:flex;flex-direction:column;gap:12px">
      <h3>Databáze MySQL / MariaDB</h3>
      <div class="multi-row"><div class="field" style="flex:1"><label>Server</label><input name="db_host" value="<?= h($_POST['db_host'] ?? 'localhost') ?>"></div><div class="field" style="flex:1"><label>Název databáze</label><input name="db_name" value="<?= h($_POST['db_name'] ?? '') ?>" required></div></div>
      <div class="multi-row"><div class="field" style="flex:1"><label>Uživatel</label><input name="db_user" value="<?= h($_POST['db_user'] ?? '') ?>" required></div><div class="field" style="flex:1"><label>Heslo</label><input name="db_pass" type="password"></div></div>
      <div class="field"><label>Předpona tabulek</label><input name="db_prefix" value="<?= h($_POST['db_prefix'] ?? 'pst_') ?>" pattern="[A-Za-z0-9_]*" maxlength="20"><span class="hint">Všechny tabulky systému dostanou tuto předponu (např. <code>pst_subjects</code>), takže se nepomíchají s jiným webem ve stejné databázi. Nechte „pst_“, pokud nevíte.</span></div>
      <h3>Správce</h3>
      <div class="field"><label>Jméno</label><input name="name" value="<?= h($_POST['name'] ?? 'Kamil Kopecký') ?>"></div>
      <div class="multi-row"><div class="field" style="flex:1"><label>E-mail (přihlášení)</label><input name="email" type="email" value="<?= h($_POST['email'] ?? '') ?>" required></div><div class="field" style="flex:1"><label>Heslo (min. 10 znaků)</label><input name="password" type="password" required minlength="10"></div></div>
      <h3>Klíče AI <span class="hint">(lze doplnit později v konfiguračním souboru)</span></h3>
      <div class="field"><label>OpenAI API key</label><input name="openai_key" autocomplete="off" placeholder="sk-…"></div>
      <div class="field"><label>ElevenLabs API key</label><input name="elevenlabs_key" autocomplete="off"></div>
      <h3>Start</h3>
      <div class="field"><label>Vstupní kód pro studenty na letošní akademický rok</label><input name="code" placeholder="např. sova-2026"><span class="hint">Platí do 1. září příštího roku. Další kódy přidáte v Nastavení.</span></div>
      <label class="check"><input type="checkbox" name="seed" value="1" checked> Založit výchozí předměty (Mediální výchova, Rizika internetové komunikace, …) s obrázky a kódy z rozvrhu</label>
      <label class="check"><input type="checkbox" name="outer" value="1" checked> Uložit konfiguraci o složku výš, mimo web (bezpečnější, pokud to hosting dovolí)</label>
      <button class="btn btn-sun" type="submit">Nainstalovat</button>
    </form>
  <?php endif; ?>
</div></div></body></html>
