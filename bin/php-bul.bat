@echo off
set "PHP_EXE="
if defined OTOBUS_PHP (
    call :dene "%OTOBUS_PHP%" "%~1"
    goto sonuc
)
if defined WAMP_ROOT for /d %%D in ("%WAMP_ROOT%\bin\php\php*") do call :dene "%%~fD\php.exe" "%~1"
for %%K in (C:\wamp64 C:\wamp D:\wamp64 D:\wamp) do (
    for /d %%D in ("%%K\bin\php\php*") do call :dene "%%~fD\php.exe" "%~1"
)
for %%K in (C:\xampp D:\xampp) do call :dene "%%K\php\php.exe" "%~1"
for %%P in (php.exe) do if not "%%~$PATH:P"=="" call :dene "%%~$PATH:P" "%~1"
:sonuc
if not defined PHP_EXE (
    echo Uygun PHP 8.2+ bulunamadi. OTOBUS_PHP ile php.exe tam yolunu belirtin.
    echo Gerekli eklentileri README.md dosyasindan kontrol edin.
    exit /b 1
)
echo PHP: "%PHP_EXE%"
exit /b 0
:dene
if defined PHP_EXE exit /b 0
if not exist "%~1" exit /b 0
"%~1" -r "exit(PHP_VERSION_ID >= 80200 && extension_loaded('mbstring') && ('%~2' === 'test' ? (extension_loaded('dom') && extension_loaded('xml') && extension_loaded('xmlwriter') && extension_loaded('tokenizer')) : extension_loaded('pdo_mysql')) ? 0 : 1);" >nul 2>&1
if not errorlevel 1 set "PHP_EXE=%~1"
exit /b 0
