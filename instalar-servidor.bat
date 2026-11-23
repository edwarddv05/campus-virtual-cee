@echo off
rem Instala el campus en esta PC como servidor. Clic derecho > Ejecutar como administrador.
net session >nul 2>&1 || (echo Ejecuta este archivo como administrador: clic derecho ^> Ejecutar como administrador. & pause & exit /b 1)
set /p DOMINIO=Dominio o IP del campus (por ejemplo campus.cee.uni.edu.pe): 
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\servidor\instalar-servidor.ps1" -Dominio "%DOMINIO%" %*
pause
