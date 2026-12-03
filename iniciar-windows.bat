@echo off
setlocal
cd /d "%~dp0"
title Selecto Asesores - servidor local
if not exist "vendor\autoload.php" (
  echo Falta instalar la web. Ejecuta primero instalar-windows.bat
  pause
  exit /b 1
)
if exist "public\hot" (
  echo Aviso: existe public\hot, restos de npm run dev. Se borra para usar la web compilada.
  del "public\hot"
)
echo.
echo Arrancando Selecto Asesores en http://127.0.0.1:8000
echo Para parar el servidor, cierra esta ventana o pulsa Ctrl+C.
echo.
start "" "http://127.0.0.1:8000"
php artisan serve --host=127.0.0.1 --port=8000
endlocal
