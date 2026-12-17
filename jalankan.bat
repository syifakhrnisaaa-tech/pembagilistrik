@echo off
setlocal
cd /d "%~dp0"

set "PHP="
if exist "D:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" set "PHP=D:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe"
if not defined PHP if exist "C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe" set "PHP=C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe"
if not defined PHP if exist "C:\xampp1\php\php.exe" set "PHP=C:\xampp1\php\php.exe"
if not defined PHP for /f "delims=" %%F in ('where php 2^>nul') do if not defined PHP set "PHP=%%F"

if not defined PHP goto :nophp

echo Menyiapkan database...
"%PHP%" database\setup.php
if errorlevel 1 goto :dberror

echo.
echo Server berjalan di http://localhost:8000
echo Tekan Ctrl+C untuk menghentikan.
start "" http://localhost:8000
"%PHP%" -S localhost:8000
exit /b 0

:nophp
echo PHP tidak ditemukan. Pastikan Laragon atau XAMPP terpasang.
pause
exit /b 1

:dberror
echo.
echo Database gagal disiapkan. Pastikan MariaDB/MySQL Laragon atau XAMPP sudah berjalan.
pause
exit /b 1
