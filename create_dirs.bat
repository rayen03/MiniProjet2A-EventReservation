@echo off
cd /d c:\dev\MiniProjet2A-EventReservation

echo Creating directory structure...

mkdir templates\components
mkdir templates\home
mkdir templates\event
mkdir templates\auth
mkdir templates\dashboard
mkdir templates\admin
mkdir public\css

echo.
echo Directory structure created successfully!
echo.
echo Verification:
dir /s /b /ad | find /i "templates" | sort
dir /s /b /ad | find /i "public"

pause
