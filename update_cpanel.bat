@echo off
SETLOCAL

:: --- SERVER CONFIGURATION ---
set SERVER_IP=198.54.115.155
set USERNAME=puyvstkh
set PORT=21098
set REMOTE_PATH=public_html
:: ----------------------------

echo ==========================================
echo   NMU PORTAL - COMPLETE CPANEL UPDATE
echo ==========================================
echo.

echo [1/5] Saving changes to GitHub...
git add .
git commit -m "SEO, Schema, and UI Updates"
git push origin main

echo.
echo [2/5] Compiling Assets (NPM Build)...
call npm run build

echo.
echo [3/5] Preparing Server Folders...
ssh -p %PORT% %USERNAME%@%SERVER_IP% "mkdir -p %REMOTE_PATH%/resources/views/partials/head/ && mkdir -p %REMOTE_PATH%/public/build"

echo.
echo [4/5] Uploading Updated Files...
echo -- Uploading SEO Head...
scp -P %PORT% resources/views/partials/head/all.blade.php %USERNAME%@%SERVER_IP%:%REMOTE_PATH%/resources/views/partials/head/

echo -- Uploading New CSS/JS Build...
scp -P %PORT% -r public/build %USERNAME%@%SERVER_IP%:%REMOTE_PATH%/public/

echo.
echo [5/5] Refreshing Server Cache...
ssh -p %PORT% %USERNAME%@%SERVER_IP% "cd %REMOTE_PATH% && php artisan optimize:clear && php artisan view:clear"

echo.
echo ==========================================
echo   UPDATE FINISHED SUCCESSFULLY!
echo   Website: https://puyvongheng.site/
echo ==========================================
pause
