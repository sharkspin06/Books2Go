@echo off
cd /d "%~dp0"
set "PHP=C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
if not exist "%PHP%" set "PHP=php"
"%PHP%" artisan serve --host=127.0.0.1 --port=8123 --no-reload
if errorlevel 1 pause
