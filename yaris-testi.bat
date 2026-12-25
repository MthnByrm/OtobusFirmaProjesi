@echo off
setlocal
cd /d "%~dp0"
call bin\php-bul.bat yaris-testi
if errorlevel 1 goto hata
echo MySQL veya MariaDB acik olmali. Test gecici bir veritabani kullanir.
"%PHP_EXE%" tests\sql.php
if errorlevel 1 goto hata
if not defined OTOBUS_NOPAUSE pause
exit /b 0
:hata
if not defined OTOBUS_NOPAUSE pause
exit /b 1
