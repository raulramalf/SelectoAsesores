@echo off
setlocal
cd /d "%~dp0"
title Selecto Asesores - instalacion en local
echo.
echo ===== Selecto Asesores: instalacion en local =====
echo.

where php >nul 2>&1
if errorlevel 1 (
  echo [ERROR] No se encuentra PHP. Instala Laragon o PHP 8.4 y vuelve a abrir esta ventana.
  goto fin
)
php -r "exit(version_compare(PHP_VERSION,'8.4.0','>=')?0:1);"
if errorlevel 1 (
  echo [ERROR] Se necesita PHP 8.4 o superior. Tu version es:
  php -v
  goto fin
)
where composer >nul 2>&1
if errorlevel 1 (
  echo [ERROR] No se encuentra Composer. Instalalo desde https://getcomposer.org/download/
  goto fin
)
where npm >nul 2>&1
if errorlevel 1 (
  echo [ERROR] No se encuentra Node.js / npm. Instalalo desde https://nodejs.org, version LTS.
  goto fin
)

if not exist ".env" (
  echo Creando .env a partir de .env.example ...
  copy ".env.example" ".env" >nul
)

echo.
echo [1/5] Instalando dependencias de PHP (Composer)...
call composer install
if errorlevel 1 goto error

echo.
echo [2/5] Generando la clave de la aplicacion...
php artisan key:generate
if errorlevel 1 goto error

echo.
echo [3/5] Preparando la base de datos SQLite...
set PRIMERA=0
if not exist "database\database.sqlite" (
  type nul > "database\database.sqlite"
  set PRIMERA=1
)
php artisan migrate --force
if errorlevel 1 goto error
if "%PRIMERA%"=="1" (
  echo Creando usuarios de prueba...
  php artisan db:seed --force
  if errorlevel 1 goto error
)

echo.
echo [4/5] Instalando dependencias de JavaScript (npm)...
call npm install
if errorlevel 1 goto error

echo.
echo [5/5] Compilando la web (npm run build)...
call npm run build
if errorlevel 1 goto error

echo.
echo ===== Listo. Ahora ejecuta iniciar-windows.bat para abrir la web =====
goto fin

:error
echo.
echo [ERROR] Algo ha fallado en el paso anterior. Lee el mensaje de arriba y consulta la seccion
echo         "Solucion de problemas" del README.md.

:fin
echo.
pause
endlocal
