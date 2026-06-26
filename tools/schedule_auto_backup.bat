REM Auto Backup Database Daily
REM This script schedules the backup_db.bat to run every day at 2:00 AM
REM Update the path to backup_db.bat as needed
SCHTASKS /CREATE /SC DAILY /TN "SportManagementAutoBackup" /TR "\"%~dp0backup_db.bat\"" /ST 22:08 /F

echo Scheduled daily auto backup at 10:08 PM.
pause
