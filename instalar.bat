@echo off
REM Cria o banco conecta_saude com dados de demonstracao.
REM Antes, ligue o MySQL no XAMPP Control Panel.
set PHP=php
where php >nul 2>nul || set PHP=C:\xampp\php\php.exe
"%PHP%" instalar.php %*
pause
