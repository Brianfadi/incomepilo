<?php
$host = 'localhost'; $dbname = 'incomepilo'; $dbuser = 'root'; $dbpass = '';
$pdo = new PDO("mysql:host={$host};charset=utf8mb4", $dbuser, $dbpass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$dbname}`");
$schema = file_get_contents(__DIR__ . '/install/database.sql');
$pdo->exec("SET foreign_key_checks = 0");
$stmts = array_filter(array_map('trim', explode(';', $schema)));
$i = 0; $ok = 0; $fail = 0;
foreach ($stmts as $stmt) {
    $i++;
    if (empty($stmt) || strpos($stmt, '--') === 0) continue;
    try { $pdo->exec($stmt); $ok++; }
    catch (\Throwable $e) { $fail++; echo "FAIL #$i: ".$e->getMessage()."\nSQL: ".substr($stmt,0,80)."\n"; }
}
$pdo->exec("SET foreign_key_checks = 1");
echo "Done. ok=$ok fail=$fail total_statements=$i\n";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Tables now: ".implode(', ', $tables)."\n";
