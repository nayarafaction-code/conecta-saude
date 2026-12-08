@echo off
REM Abre o site em http://localhost:8000 (feche esta janela para parar).
set PHP=php
where php >nul 2>nul || set PHP=C:\xampp\php\php.exe
echo Abrindo em http://localhost:8000
start "" http://localhost:8000
"%PHP%" -S localhost:8000 -t public public/index.php
