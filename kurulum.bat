@echo off
setlocal
cd /d "%~dp0"
call bin\php-bul.bat kurulum
if errorlevel 1 goto hata
echo MySQL veya MariaDB hizmeti acik olmali. Semayi ve ornek verileri kontrol ediyoruz.
"%PHP_EXE%" bin\kur.php
if errorlevel 1 goto hata
if not defined OTOBUS_NOPAUSE pause
exit /b 0
:hata
if not defined OTOBUS_NOPAUSE pause
exit /b 1
