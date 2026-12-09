<?php
/**
 * Údržba – spouštějte cronem jednou denně (není nutné, ale udržuje databázi štíhlou):
 *   php /cesta/k/studenti/cron/maintenance.php
 * Maže staré statistiky (13 měsíců), staré záznamy přítomnosti, koš po 30 dnech a zprávy chatu z minulých akademických let.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
Stats::cleanup();
Db::q('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
Db::q('DELETE FROM chat_users WHERE created_at < NOW() - INTERVAL 2 YEAR AND id NOT IN (SELECT DISTINCT chat_user_id FROM chat_messages WHERE chat_user_id IS NOT NULL)');
foreach (Db::all('SELECT id FROM presentations WHERE deleted_at < NOW() - INTERVAL 30 DAY') as $p) { Upload::rrmdir(STORAGE . '/pres/' . $p['id']); Db::q('DELETE FROM presentations WHERE id = ?', [$p['id']]); }
Db::q('DELETE FROM subjects WHERE deleted_at < NOW() - INTERVAL 30 DAY');
echo "OK " . date('c') . "\n";
