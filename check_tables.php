<?php
require_once 'config/db.php';
require_once 'app/models/GameTable.php';
$m = new GameTable();
$t = $m->getAll();
echo 'Number of tables: ' . count($t) . PHP_EOL;
?>