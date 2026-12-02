@echo off
cd /d "%~dp0"

echo Starting AI Capstone...

start "" http://localhost:8000/

"C:\xampp\php\php.exe" -S localhost:8000

pause