@echo off
rem ======================================================================
rem  Cafe Marahuyo Inventory System - stop on Windows
rem  Double-click this file to stop the system. Your data is kept.
rem ======================================================================
setlocal EnableExtensions
title Cafe Marahuyo Inventory - stop
cd /d "%~dp0"

where docker >nul 2>&1
if not errorlevel 1 goto have_docker
if exist "%ProgramFiles%\Docker\Docker\resources\bin\docker.exe" set "PATH=%ProgramFiles%\Docker\Docker\resources\bin;%PATH%"
where docker >nul 2>&1
if errorlevel 1 goto not_running
:have_docker
docker info >nul 2>&1
if errorlevel 1 goto not_running

echo  Stopping Cafe Marahuyo Inventory...
docker compose stop
if errorlevel 1 goto failed
echo.
echo  Stopped. Your data is kept.
echo  Double-click start-windows.bat to start it again.
echo.
pause
exit /b 0

:not_running
echo  Docker Desktop is not running, so the system is already stopped.
echo.
pause
exit /b 0

:failed
echo.
echo  Could not stop the system. Open Docker Desktop and stop it from the
echo  Containers page, or run "docker compose stop" in this folder.
echo.
pause
exit /b 1
