@echo off
title Barangay System - START
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0system\launcher.ps1" -Action start
if errorlevel 1 (
  echo.
  echo   Something went wrong. Take a photo of this window and send it to your IT contact.
  pause
  exit /b 1
)
timeout /t 10
