@echo off
REM Start XAMPP MySQL for AI Camera POS on port 3307
REM (Port 3306 is often used by MySQL80)

netstat -ano | findstr ":3307" >nul
if %ERRORLEVEL%==0 (
  echo MySQL already listening on port 3307
  exit /b 0
)

echo Starting MySQL on port 3307...
start "" /B "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\htdocs\Ai_scan_pos_system\database\mysql_pos.ini"
timeout /t 3 >nul
echo Done. App DB port: 3307
echo Login: http://localhost/Ai_scan_pos_system/login.php
