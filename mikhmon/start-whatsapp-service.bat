@echo off
echo Starting WhatsApp Service for Mikhmon...
echo.
echo Please make sure you have Node.js installed!
echo.

cd /d "%~dp0"
cd whatsapp-service

echo Installing dependencies...
call npm install

echo.
echo Starting WhatsApp service...
echo.
echo Open your WhatsApp on your phone and scan the QR code that will appear.
echo.

node server.js

pause