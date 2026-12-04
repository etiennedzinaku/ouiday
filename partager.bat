@echo off
title OuiDay - lien de partage
cd /d "%~dp0"

rem PHP installe par winget : on l'ajoute au PATH si Windows ne le connait pas encore
where php >nul 2>nul
if errorlevel 1 (
    for /d %%D in ("%LOCALAPPDATA%\Microsoft\WinGet\Packages\PHP.PHP.NTS.8.4_*") do set "PATH=%%D;%PATH%"
)
where php >nul 2>nul
if errorlevel 1 (
    echo PHP introuvable : impossible de lancer le site.
    pause
    exit /b 1
)

rem 1. MySQL (XAMPP) s'il ne tourne pas deja
tasklist /FI "IMAGENAME eq mysqld.exe" | find /I "mysqld.exe" >nul
if errorlevel 1 (
    if exist "C:\xampp\mysql\bin\mysqld.exe" (
        echo Demarrage de MySQL...
        start "OuiDay - MySQL" /min "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
        timeout /t 5 /nobreak >nul
    ) else (
        echo MySQL introuvable : ouvre XAMPP et demarre MySQL.
    )
)

rem 2. Le site Laravel sur http://localhost:8000
start "OuiDay - serveur" /min php artisan serve --port=8000
timeout /t 3 /nobreak >nul

rem 3. Le tunnel Cloudflare : il affiche un lien https://....trycloudflare.com
echo.
echo ============================================================
echo  Le lien a partager va apparaitre ci-dessous, il se termine
echo  par  .trycloudflare.com  (Ctrl + clic pour l'ouvrir).
echo  Pour tout arreter : fermer cette fenetre et "OuiDay - serveur".
echo ============================================================
echo.
cloudflared tunnel --url http://localhost:8000
pause
