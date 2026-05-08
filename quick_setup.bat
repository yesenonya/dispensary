@echo off
echo Setting up Ebenezer Dispensary Database...
echo.

REM Check if MySQL is available
mysql --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ERROR: MySQL is not accessible. Please start MySQL in XAMPP first.
    pause
    exit /b 1
)

echo Creating database and importing data...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS ebenezer_dispensary;"
mysql -u root ebenezer_dispensary < database_setup.sql

if %errorlevel% equ 0 (
    echo.
    echo SUCCESS! Database setup completed.
    echo You can now access the system at: http://localhost/dispensary/
    echo Login with: admin / 1234
) else (
    echo.
    echo ERROR: Database setup failed. Please check MySQL connection.
)

echo.
pause
