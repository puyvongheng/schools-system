@echo off
SETLOCAL

:: --- CONFIGURATION ---
set SERVER_IP=198.54.115.155
set USERNAME=puyvstkh
set PORT=21098
set REMOTE_PATH=public_html/myapp
:: ---------------------

echo ==========================================
echo   NMU PORTAL - REMOTE DEPLOYMENT
echo ==========================================
echo.

echo [1/5] Pushing changes to GitHub...
git add .
git commit -m "SEO and UI Update"
git push origin main

echo.
echo [2/5] Building production assets locally...
:: This builds your Javascript and CSS files
call npm run build

echo.
echo [3/5] Creating folders on server...
:: This fixes the "No such file" error by making the folders first
ssh -p %PORT% %USERNAME%@%SERVER_IP% "mkdir -p %REMOTE_PATH%/resources/views/partials/head/ && mkdir -p %REMOTE_PATH%/public/build"

echo.
echo [4/5] Uploading modified SEO file...
scp -P %PORT% resources/views/partials/head/all.blade.php %USERNAME%@%SERVER_IP%:%REMOTE_PATH%/resources/views/partials/head/

echo.
echo [5/5] Clearing remote Laravel cache...
ssh -p %PORT% %USERNAME%@%SERVER_IP% "cd %REMOTE_PATH% && php artisan optimize:clear && php artisan view:clear"

echo.
echo ==========================================
echo   DEPLOYMENT SUCCESSFUL!
echo ==========================================
pause
