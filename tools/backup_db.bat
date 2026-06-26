@echo off
setlocal enabledelayedexpansion
REM Auto Backup MySQL Database
set DB_USER=root
set DB_PASS=
set DB_NAME=sport_management
set BACKUP_DIR=%~dp0..\logs

set DATE=%DATE:~10,4%-%DATE:~4,2%-%DATE:~7,2%_%TIME:~0,2%%TIME:~3,2%%TIME:~6,2%
set BACKUP_FILE=%BACKUP_DIR%\db_backup_%DATE%.sql
set LOG_FILE=%BACKUP_DIR%\auto_backup_log.txt

REM Remove spaces from time
set BACKUP_FILE=%BACKUP_FILE: =0%

if not exist %BACKUP_DIR% mkdir %BACKUP_DIR%


echo [%DATE% %TIME%] Starting backup... > "%LOG_FILE%"
"C:\xampp\mysql\bin\mysqldump.exe" -u %DB_USER% %DB_NAME% > "%BACKUP_FILE%" 2>>"%LOG_FILE%"

if %ERRORLEVEL%==0 (
    echo [%DATE% %TIME%] Backup success: %BACKUP_FILE% >> "%LOG_FILE%"
    REM === Send to Telegram ===
    set TELEGRAM_TOKEN=8782205470:AAEwDXzr6b2WJtirPYi2m3FJsxasuXtoidw
    set TELEGRAM_CHAT_ID=-5223033825
    curl -v -F "chat_id=!TELEGRAM_CHAT_ID!" -F document=@"%BACKUP_FILE%" https://api.telegram.org/bot!TELEGRAM_TOKEN!/sendDocument >> "%LOG_FILE%" 2>&1
    echo [%DATE% %TIME%] Sent to Telegram >> "%LOG_FILE%"
) else (
    echo [%DATE% %TIME%] Backup failed! >> "%LOG_FILE%"
)
