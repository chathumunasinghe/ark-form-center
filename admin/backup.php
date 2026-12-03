<?php
require_once __DIR__ . '/_auth.php'; require_staff('backup');
if (is_post()) {
    csrf_check();
    @set_time_limit(300);
    $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_COLUMN);
    log_activity('backup', 'database', null, 'Database backup downloaded (' . count($tables) . ' tables)');
    $name = 'ark-backup-' . date('Y-m-d_H-i') . '.sql';
    header('Content-Type: application/sql; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $name . '"'); header('Cache-Control: no-store');
    echo "-- ARK Form Center database backup\n-- Created: " . date('Y-m-d H:i:s') . " (Asia/Karachi)\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";
    foreach ($tables as $t) {
        $create = $pdo->query('SHOW CREATE TABLE `' . str_replace('`', '``', $t) . '`')->fetch(PDO::FETCH_NUM);
        echo "-- Table: $t\nDROP TABLE IF EXISTS `$t`;\n" . $create[1] . ";\n\n";
        $rows = $pdo->query('SELECT * FROM `' . str_replace('`', '``', $t) . '`'); $batch = [];
        $flush = function () use (&$batch, $t) { if ($batch) { echo "INSERT INTO `$t` VALUES\n" . implode(",\n", $batch) . ";\n"; $batch = []; } };
        while ($r = $rows->fetch(PDO::FETCH_NUM)) {
            $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $r)) . ')';
            if (count($batch) >= 200) $flush();
        }
        $flush(); echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    exit;
}
admin_header('Database Backup', 'backup');
?>
<div class="card-a" style="max-width:720px">
  <h2><i class="bi bi-database-down"></i> Download a backup</h2>
  <p class="text-muted">Creates a complete copy of the website data (products, customers, orders, enquiries, settings and so on) as one <b>.sql</b> file that can be imported with phpMyAdmin. Uploaded images are stored in the <code>uploads/</code> folder and should be copied separately.</p>
  <ul class="small text-muted">
    <li>The file contains customer details and password hashes - store it somewhere private.</li>
    <li>Take a backup regularly, and before any big update.</li>
    <li>Only administrators can create backups. Each download is recorded in the Activity Log.</li>
  </ul>
  <form method="post"><?= csrf_field() ?><button class="btn btn-primary"><i class="bi bi-download"></i> Download backup (.sql)</button></form>
</div>
<?php admin_footer();
