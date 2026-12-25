@echo off
setlocal
cd /d "%~dp0"
call bin\php-bul.bat test
if errorlevel 1 goto hata
echo PHPUnit testleri basliyor. Veritabani hizmeti gerekmez.
"%PHP_EXE%" vendor\bin\phpunit
if errorlevel 1 goto hata
if not defined OTOBUS_NOPAUSE pause
exit /b 0
:hata
if not defined OTOBUS_NOPAUSE pause
exit /b 1
