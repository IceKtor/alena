@echo off
setlocal EnableExtensions DisableDelayedExpansion
set "SYNC_SCRIPT=%~dp0tools\sync.ps1"
if not exist "%SYNC_SCRIPT%" set "SYNC_SCRIPT=%~dp0sync.ps1"
if not exist "%SYNC_SCRIPT%" (
    echo Missing tools\sync.ps1. Copy it together with sync.bat.
    pause
    exit /b 1
)
if "%~1"=="" (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%SYNC_SCRIPT%"
) else (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%SYNC_SCRIPT%" -ProjectRoot "%~f1" -MetadataPath "%~f1.sync.git"
)
exit /b %errorlevel%
