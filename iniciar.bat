@echo off
rem Instala (na primeira vez) e inicia o sistema em http://localhost:8000
chcp 65001 >nul
cd /d "%~dp0"

set "PHP=php"
where php >nul 2>nul
if errorlevel 1 set "PHP=C:\xampp\php\php.exe"

"%PHP%" -r "exit(PHP_VERSION_ID >= 80100 ? 0 : 1);"
if errorlevel 1 (
    echo PHP 8.1 ou superior nao encontrado. Verifique o PATH ou a instalacao do XAMPP.
    pause
    exit /b 1
)

"%PHP%" database\instalar_local.php
if errorlevel 1 (
    pause
    exit /b 1
)

echo.
echo Sistema em http://localhost:8000   (Ctrl+C para encerrar)
"%PHP%" -S localhost:8000 -t public
pause
