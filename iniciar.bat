@echo off
rem Abre la plataforma con XAMPP. Usa su propia base en el puerto 3307 y no toca otras.
cd /d "%~dp0"
set "BD=%LOCALAPPDATA%\PlataformaEscolar\mysql"
if not exist "C:\xampp\php\php.exe" (echo Instala XAMPP en C:\xampp & pause & exit /b 1)
if not exist .env copy .env.example .env >nul
if not exist "%LOCALAPPDATA%\PlataformaEscolar" mkdir "%LOCALAPPDATA%\PlataformaEscolar"
if not exist "%BD%\mysql" "C:\xampp\mysql\bin\mysql_install_db.exe" --datadir="%BD%" >nul
start "Base de datos - no cerrar" /min "C:\xampp\mysql\bin\mysqld.exe" --no-defaults --datadir="%BD%" --port=3307 --bind-address=127.0.0.1 --console
timeout /t 8 /nobreak >nul
"C:\xampp\php\php.exe" instalar.php
start "" http://localhost:8000
"C:\xampp\php\php.exe" -S localhost:8000 -t public
pause
