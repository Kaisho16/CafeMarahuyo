@echo off
rem ======================================================================
rem  Cafe Marahuyo Inventory System - start on Windows
rem  Double-click this file. It starts Docker Desktop if needed, creates
rem  the settings file (.env) on the first run, starts the system and opens
rem  it in your browser.
rem ======================================================================
setlocal EnableExtensions
title Cafe Marahuyo Inventory
cd /d "%~dp0"

echo.
echo  Cafe Marahuyo Inventory System
echo  ==============================
echo.

if not exist "docker-compose.yml" goto not_extracted

echo "%~dp0" | find /i "OneDrive" >nul
if not errorlevel 1 echo  Note: this folder is inside OneDrive. If the start fails, move the folder to C:\CafeMarahuyo and try again.

rem ---- Docker Desktop must be installed and running ---------------------
rem Right after installing Docker Desktop, Windows may not have updated PATH yet.
where docker >nul 2>&1
if not errorlevel 1 goto have_docker
if exist "%ProgramFiles%\Docker\Docker\resources\bin\docker.exe" set "PATH=%ProgramFiles%\Docker\Docker\resources\bin;%PATH%"
where docker >nul 2>&1
if errorlevel 1 goto no_docker
:have_docker

docker info >nul 2>&1
if not errorlevel 1 goto docker_ready
echo  Starting Docker Desktop. This can take a minute...
if exist "%ProgramFiles%\Docker\Docker\Docker Desktop.exe" start "" "%ProgramFiles%\Docker\Docker\Docker Desktop.exe"
set /a WAITED=0
:wait_docker
call :sleep 3
docker info >nul 2>&1
if not errorlevel 1 goto docker_ready
set /a WAITED+=3
if %WAITED% GEQ 180 goto docker_not_running
goto wait_docker

:docker_ready
docker compose version >nul 2>&1
if errorlevel 1 goto no_compose

rem ---- Settings file -----------------------------------------------------
set "FIRST_RUN=0"
if exist ".env" goto have_env
if not exist ".env.example" goto env_failed
copy /y ".env.example" ".env" >nul
if errorlevel 1 goto env_failed
set "FIRST_RUN=1"
echo  Created the settings file .env from .env.example.
:have_env

set "APP_PORT=8080"
for /f "usebackq eol=# tokens=1,* delims==" %%A in (".env") do if /i "%%A"=="APP_PORT" set "APP_PORT=%%B"
if "%APP_PORT%"=="" set "APP_PORT=8080"

rem ---- Build and start ---------------------------------------------------
echo.
echo  Starting the system. The first start downloads SQL Server and builds
echo  the web server, which takes 5 to 15 minutes. Later starts are faster.
echo.
docker compose up -d --build
if errorlevel 1 goto start_failed

rem ---- Wait until the web page answers, then open it ---------------------
echo.
echo  Waiting for the web page to respond...
where curl >nul 2>&1
if errorlevel 1 goto open_browser
set /a TRIES=0
:wait_web
set "CODE="
for /f %%C in ('curl -s -o nul -w "%%{http_code}" "http://localhost:%APP_PORT%/login.php" 2^>nul') do set "CODE=%%C"
if "%CODE%"=="200" goto open_browser
set /a TRIES+=1
if %TRIES% GEQ 30 goto open_browser
call :sleep 2
goto wait_web

:open_browser
start "" "http://localhost:%APP_PORT%"
echo.
echo  The system is running at http://localhost:%APP_PORT%
if "%FIRST_RUN%"=="1" echo  First sign-in: username admin, password Admin@2026. Change it afterwards from the avatar menu.
echo.
echo  To stop the system, double-click stop-windows.bat. Your data is kept.
echo.
pause
exit /b 0

rem ---- Problems ----------------------------------------------------------
:not_extracted
echo  This file must be run from inside the project folder.
echo  Unzip the whole project first, for example to C:\CafeMarahuyo,
echo  then double-click start-windows.bat inside that folder.
goto fail

:no_docker
echo  Docker Desktop is not installed.
echo  Install it from https://www.docker.com/products/docker-desktop/
echo  restart Windows if the installer asks, then run this file again.
goto fail

:docker_not_running
echo  Docker Desktop did not start within 3 minutes.
echo  Open Docker Desktop from the Start menu, wait until it shows
echo  Engine running, then run this file again.
goto fail

:no_compose
echo  This version of Docker Desktop is too old. Update Docker Desktop,
echo  then run this file again.
goto fail

:env_failed
echo  Could not create the settings file .env from .env.example.
echo  Make sure the whole project was unzipped and the folder is not read-only.
goto fail

:start_failed
echo.
echo  The system did not start. Common causes:
echo   - "port is already allocated": another program uses port %APP_PORT% or 14333.
echo     Open .env with Notepad and change APP_PORT or DB_HOST_PORT to a free
echo     port, for example APP_PORT=8090 or DB_HOST_PORT=14334. Save the file
echo     and run this file again.
echo   - Docker Desktop does not have enough memory. SQL Server needs about 2 GB.
echo.
echo  Current status:
docker compose ps
echo.
echo  For details, run this in a terminal opened in this folder:
echo     docker compose logs db db-init
goto fail

:fail
echo.
pause
exit /b 1

rem ---- Helpers -----------------------------------------------------------
:sleep
rem Waits about %1 seconds. ping is used because timeout fails without a console.
set /a PINGS=%~1+1
ping -n %PINGS% 127.0.0.1 >nul
exit /b 0
