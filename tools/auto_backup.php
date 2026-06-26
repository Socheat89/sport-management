<?php
// Auto backup database and send to Telegram
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/helpers/TelegramHelper.php';

function backupDatabase($backupFile)
{
    $host = DB_HOST;
    $db = DB_NAME;
    $user = DB_USER;
    $pass = DB_PASS;
    $charset = DB_CHARSET;

    $command = "mysqldump --host=$host --user=$user --password=$pass --default-character-set=$charset $db > $backupFile";
    system($command, $retval);
    return $retval === 0;
}

function sendBackupToTelegram($backupFile)
{
    $token = '8782205470:AAEwDXzr6b2WJtirPYi2m3FJsxasuXtoidw'; // ដាក់ token Telegram bot
    $chatId = '-5223033825'; // ដាក់ chat id Telegram
    if (!$token || !$chatId) {
        TelegramHelper::send("[Backup] Telegram token or chat id not set.");
        return false;
    }
    $url = "https://api.telegram.org/bot{$token}/sendDocument";
    $postFields = [
        'chat_id' => $chatId,
        'document' => new CURLFile($backupFile)
    ];
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type:multipart/form-data"]);
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    $output = curl_exec($ch);
    curl_close($ch);
    return $output;
}

$date = date('Ymd_His');
$backupFile = __DIR__ . "/../logs/db_backup_{$date}.sql";
if (backupDatabase($backupFile)) {
    echo "Database backup created: $backupFile\n";
    echo "\n[Backup] Database backup រួចរាល់!\n";
} else {
    echo "Database backup failed.\n";
    echo "\n[Backup] Database backup មិនបានជោគជ័យ!\n";
}
