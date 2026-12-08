@echo off
title Barangay System - Import backup
if "%~1"=="" (
  echo.
  echo   Drag a .sql backup file onto IMPORT-BACKUP.bat to import it.
  echo.
  pause
  exit /b 1
)
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0system\launcher.ps1" -Action import -File "%~1"
echo.
pause
