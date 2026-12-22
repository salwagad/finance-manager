@echo off
cd /d "%~dp0"
if not exist ".env" (
    echo ERREUR : copiez .env.example en .env et remplissez GROQ_API_KEY
    pause
    exit /b 1
)
echo Demarrage du service IA sur le port 8001...
python -m uvicorn main:app --host 127.0.0.1 --port 8001 --reload
pause
