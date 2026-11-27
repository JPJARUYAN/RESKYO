@echo off
cd /d "%~dp0.."
start "reskyo-queue" /min cmd /c "php artisan queue:work --sleep=1 --tries=3 > storage\logs\queue-run.log 2>&1"
php artisan serve --host=0.0.0.0 --port=8000 > "%~dp0logs\serve-run.log" 2>&1
