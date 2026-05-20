@echo off
setlocal

set "XAMPP_DIR=C:\xampp"
set "MYSQL_START=%XAMPP_DIR%\mysql_start.bat"
set "PHP_EXE=%XAMPP_DIR%\php\php.exe"
set "HTDOCS_DIR=%XAMPP_DIR%\htdocs"
set "TARGET_FOLDER=psychometric-test-sys"
set "TARGET_DIR=%HTDOCS_DIR%\%TARGET_FOLDER%"
set "APP_PORT=3550"
set "APP_URL=http://localhost:%APP_PORT%/login"
set "SOURCE_DIR=%~dp0"

echo Syncing project to %TARGET_DIR% ...
if not exist "%TARGET_DIR%" mkdir "%TARGET_DIR%"
robocopy "%SOURCE_DIR%" "%TARGET_DIR%" /E /R:1 /W:1 /NFL /NDL /NJH /NJS /NP >nul

echo Starting XAMPP MySQL...
if exist "%MYSQL_START%" (
  call "%MYSQL_START%"
) else (
  echo MySQL start script not found at: %MYSQL_START%
)

echo Checking local PHP server on port %APP_PORT%...
netstat -ano | findstr ":%APP_PORT%" >nul
if %errorlevel% neq 0 (
  if exist "%PHP_EXE%" (
    echo Starting PHP server on localhost:%APP_PORT% ...
    start "Psychometric PHP Server" /min "%PHP_EXE%" -S localhost:%APP_PORT% -t "%TARGET_DIR%"
  ) else (
    echo PHP executable not found at: %PHP_EXE%
  )
) else (
  echo Port %APP_PORT% is already in use. Reusing existing service.
)

timeout /t 2 /nobreak >nul

echo Opening app: %APP_URL%
start "" "%APP_URL%"
start "" "http://localhost/phpmyadmin/"

echo.
echo If login does not load, confirm MySQL is running and port %APP_PORT% is free.
echo and create database: psychometric_mvp in phpMyAdmin.
echo.
pause
