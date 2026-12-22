@echo off
setlocal
cd /d "%~dp0python_service"
if exist "venv\Scripts\python.exe" (
  "venv\Scripts\python.exe" -c "import flask, numpy" >nul 2>nul
  if not errorlevel 1 goto run
)
echo Menyediakan venv Python (sekali sahaja)...
python -m venv venv || ( echo [X] Python 3.10+ belum dipasang. & pause & exit /b 1 )
"venv\Scripts\python.exe" -m pip install -r requirements.txt || ( pause & exit /b 1 )
:run
echo Perkhidmatan AHP berjalan di http://127.0.0.1:5000  - biarkan tetingkap ini terbuka.
"venv\Scripts\python.exe" app.py
pause
