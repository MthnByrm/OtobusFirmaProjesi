@echo off
setlocal
cd /d "%~dp0"
call bin\php-bul.bat baslat
if errorlevel 1 goto hata
echo Tarayicida http://127.0.0.1:8030/ adresini acin. Durdurmak icin Ctrl+C.
"%PHP_EXE%" -S 127.0.0.1:8030 -t public
if errorlevel 1 goto hata
if not defined OTOBUS_NOPAUSE pause
exit /b 0
:hata
if not defined OTOBUS_NOPAUSE pause
exit /b 1
