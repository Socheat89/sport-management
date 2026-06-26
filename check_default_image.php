<?php
require_once 'config/db.php';
require_once 'app/models/Setting.php';
$s = new Setting();
echo 'Default table image: ' . ($s->getValue('default_table_image') ?: 'NOT SET') . PHP_EOL;
?>