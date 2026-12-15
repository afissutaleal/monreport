<?php
// scripts/list_large_files.php
$files = glob(__DIR__ . '/../*.php');
$result = [];
foreach ($files as $file) {
    $name = basename($file);
    if (strpos($name, 'migrate') !== false || strpos($name, 'seed') !== false) continue;
    $count = count(file($file));
    $result[$name] = $count;
}
arsort($result);
foreach ($result as $name => $count) {
    if ($count > 300) {
        printf("%-35s : %5d baris\n", $name, $count);
    }
}
