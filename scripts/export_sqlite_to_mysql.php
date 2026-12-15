<?php
/**
 * Export database/monreport.sqlite -> database/monreport_mysql.sql
 * Produces MySQL / MariaDB compatible dump for cPanel / InfinityFree phpMyAdmin.
 */
$sqlitePath = __DIR__ . '/../database/monreport.sqlite';
$outPath = __DIR__ . '/../database/monreport_mysql.sql';

$pdo = new PDO('sqlite:' . $sqlitePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$fh = fopen($outPath, 'w');
if (!$fh) {
    fwrite(STDERR, "Cannot open output file: $outPath\n");
    exit(1);
}

fwrite($fh, "-- ==============================================================\n");
fwrite($fh, "-- MONREPORT DATABASE DUMP (MySQL / MariaDB Compatible)\n");
fwrite($fh, "-- Generated from monreport.sqlite for phpMyAdmin / freedev.app\n");
fwrite($fh, "-- Date: " . date('Y-m-d H:i:s') . "\n");
fwrite($fh, "-- ==============================================================\n\n");
fwrite($fh, "SET FOREIGN_KEY_CHECKS = 0;\n");
fwrite($fh, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
fwrite($fh, "SET NAMES utf8mb4;\n");
fwrite($fh, "SET time_zone = \"+00:00\";\n\n");

$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);

$totalRows = 0;
foreach ($tables as $table) {
    $cols = $pdo->query("PRAGMA table_info(\"{$table}\")")->fetchAll();
    if (empty($cols)) continue;

    // Inspect max lengths of text columns so VARCHAR/TEXT/LONGTEXT is safe
    $maxLens = [];
    foreach ($cols as $c) {
        $cname = $c['name'];
        $maxLen = (int)$pdo->query("SELECT COALESCE(MAX(LENGTH(\"{$cname}\")), 0) FROM \"{$table}\"")->fetchColumn();
        $maxLens[$cname] = $maxLen;
    }

    fwrite($fh, "-- -------------------------------------------------------------\n");
    fwrite($fh, "-- Table structure for table `{$table}`\n");
    fwrite($fh, "-- -------------------------------------------------------------\n");
    fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
    fwrite($fh, "CREATE TABLE `{$table}` (\n");

    $colDefs = [];
    $pkCols = [];
    foreach ($cols as $c) {
        $cname = $c['name'];
        $ctype = strtoupper(trim((string)$c['type']));
        $notnull = ((int)$c['notnull'] === 1);
        $dflt = $c['dflt_value'];
        $isPk = ((int)$c['pk'] > 0);
        if ($isPk) $pkCols[(int)$c['pk']] = $cname;

        $isAutoInc = ($isPk && count(array_filter($cols, fn($x) => (int)$x['pk'] > 0)) === 1 && (strpos($ctype, 'INT') !== false || $ctype === ''));

        if ($isAutoInc) {
            $sqlType = 'INT';
        } elseif (strpos($ctype, 'INT') !== false) {
            $sqlType = 'INT';
        } elseif (strpos($ctype, 'REAL') !== false || strpos($ctype, 'FLOAT') !== false || strpos($ctype, 'DOUBLE') !== false || strpos($ctype, 'NUM') !== false) {
            $sqlType = 'DOUBLE';
        } elseif (strpos($ctype, 'DATETIME') !== false) {
            $sqlType = 'DATETIME';
        } elseif (strpos($ctype, 'DATE') !== false) {
            $sqlType = 'VARCHAR(30)';
        } elseif (strpos($ctype, 'BLOB') !== false) {
            $sqlType = 'LONGBLOB';
        } else {
            $ml = $maxLens[$cname] ?? 0;
            if ($ml > 60000) {
                $sqlType = 'LONGTEXT';
            } elseif ($ml > 250 || strpos($cname, 'desc') !== false || strpos($cname, 'data') !== false || strpos($cname, 'notes') !== false || strpos($cname, 'json') !== false || strpos($cname, 'signature') !== false || strpos($cname, 'content') !== false || strpos($cname, 'member') !== false || strpos($cname, 'detail') !== false) {
                $sqlType = 'LONGTEXT';
            } else {
                $sqlType = 'VARCHAR(255)';
            }
        }

        $def = "  `{$cname}` {$sqlType}";
        if ($isAutoInc) {
            $def .= " NOT NULL AUTO_INCREMENT";
        } else {
            $def .= $notnull ? " NOT NULL" : " NULL";
            if ($dflt !== null && $sqlType !== 'LONGTEXT' && $sqlType !== 'TEXT' && $sqlType !== 'LONGBLOB') {
                $dfltClean = trim((string)$dflt);
                if (strcasecmp($dfltClean, 'CURRENT_TIMESTAMP') === 0 || strcasecmp($dfltClean, "(datetime('now'))") === 0 || strcasecmp($dfltClean, "(date('now'))") === 0) {
                    if ($sqlType === 'DATETIME') {
                        $def .= " DEFAULT CURRENT_TIMESTAMP";
                    }
                } elseif (is_numeric($dfltClean) || preg_match("/^'.*'$/", $dfltClean)) {
                    $def .= " DEFAULT {$dfltClean}";
                }
            }
        }
        $colDefs[] = $def;
    }

    if (!empty($pkCols)) {
        ksort($pkCols);
        $pkStr = implode('`, `', $pkCols);
        $colDefs[] = "  PRIMARY KEY (`{$pkStr}`)";
    }

    fwrite($fh, implode(",\n", $colDefs) . "\n");
    fwrite($fh, ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n");

    // Dump data in batches
    $colNames = array_map(fn($c) => $c['name'], $cols);
    $colListSql = '`' . implode('`, `', $colNames) . '`';

    $stmt = $pdo->query("SELECT * FROM \"{$table}\"");
    $batch = [];
    $rowCount = 0;
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $vals = [];
        foreach ($colNames as $cn) {
            $v = $row[$cn];
            if ($v === null) {
                $vals[] = 'NULL';
            } elseif (is_int($v) || is_float($v)) {
                $vals[] = (string)$v;
            } else {
                $escaped = str_replace(
                    ["\\", "\0", "\n", "\r", "'", "\"", "\x1a"],
                    ["\\\\", "\\0", "\\n", "\\r", "\\'", "\\\"", "\\Z"],
                    (string)$v
                );
                $vals[] = "'" . $escaped . "'";
            }
        }
        $batch[] = '(' . implode(', ', $vals) . ')';
        $rowCount++;
        $totalRows++;
        if (count($batch) >= 250) {
            fwrite($fh, "INSERT INTO `{$table}` ({$colListSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
            $batch = [];
        }
    }
    if (!empty($batch)) {
        fwrite($fh, "INSERT INTO `{$table}` ({$colListSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
    }
    if ($rowCount > 0) {
        fwrite($fh, "\n");
    }
    echo "Exported {$table}: {$rowCount} rows\n";
}

fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
fclose($fh);

echo "DONE! Total tables: " . count($tables) . ", Total rows: {$totalRows}\n";
echo "Output size: " . round(filesize($outPath) / 1024 / 1024, 2) . " MB\n";
