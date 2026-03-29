@echo off
cd /d c:\dev\MiniProjet2A-EventReservation

echo Creating directory structure...

mkdir templates\home 2>nul
mkdir templates\event 2>nul
mkdir templates\auth 2>nul
mkdir templates\dashboard 2>nul
mkdir templates\admin 2>nul
mkdir templates\components 2>nul
mkdir src\Security 2>nul

echo.
echo All directories created successfully!
