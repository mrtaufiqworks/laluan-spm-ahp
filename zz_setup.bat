@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
if not exist "%PHP%" (
  echo [X] PHP XAMPP tidak dijumpai di %PHP%
  pause & exit /b 1
)
if not exist "%MYSQL%" (
  echo [X] MySQL XAMPP tidak dijumpai di %MYSQL%
  pause & exit /b 1
)
"%MYSQL%" -u root -e "SELECT 1" >nul 2>nul
if errorlevel 1 (
  echo [X] MySQL belum berjalan. Buka XAMPP Control Panel dan tekan Start pada MySQL.
  pause & exit /b 1
)
echo [1] Cipta semula pangkalan data zz_myfuturepath (data dummy sahaja)...
"%MYSQL%" -u root -e "DROP DATABASE IF EXISTS `zz_myfuturepath`; CREATE DATABASE `zz_myfuturepath` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if errorlevel 1 ( echo [X] Gagal cipta DB & pause & exit /b 1 )
echo [2] Import struktur + data rujukan laluan (database\sistem_cadangan.sql)...
"%MYSQL%" -u root --default-character-set=utf8mb4 zz_myfuturepath < "database\sistem_cadangan.sql"
if errorlevel 1 ( echo [X] Import gagal & pause & exit /b 1 )
echo [3] Tambah pelajar dummy...
"%MYSQL%" -u root --default-character-set=utf8mb4 zz_myfuturepath < "database\zz_demo_tambahan.sql"
if errorlevel 1 ( echo [X] Data dummy gagal & pause & exit /b 1 )
(
echo LaluanSPM - akaun DEMO ^(localhost^)
echo Laman  : http://localhost/zz_myfuturepath/web/
echo.
echo Admin  : admin@sistem.local / Admin@123
echo Pelajar: pelajar@demo.local / Demo-Pelajar-2027   ^(gred SPM sudah diisi^)
echo Pelajar: pelajar2@demo.local / Demo-Pelajar-2027  ^(akaun kosong^)
echo.
echo PENTING: jalankan zz_start_python.bat dahulu ^(perkhidmatan pengiraan AHP di port 5000^).
) > zz_LOGIN-INFO.txt
echo.
echo SIAP. Seterusnya: klik zz_start_python.bat, kemudian buka http://localhost/zz_myfuturepath/web/
start "" notepad "%CD%\zz_LOGIN-INFO.txt"
pause
