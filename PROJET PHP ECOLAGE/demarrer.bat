@echo off
cd /d "%~dp0"
set PHP=php
if exist "C:\xampp\php\php.exe" set PHP=C:\xampp\php\php.exe
echo Gestion Paiement Ecolage ISINFO - http://localhost:8000
echo (Ctrl+C pour arreter)
start "" http://localhost:8000
"%PHP%" -S localhost:8000 index.php
