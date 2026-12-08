@echo off
title Barangay System - STOP
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0system\launcher.ps1" -Action stop
echo.
pause
