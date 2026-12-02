AI CAPSTONE - XAMPP + VS CODE

1. Copy this complete AI_Capstone folder to C:\xampp\htdocs\AI_Capstone
2. Start Apache and MySQL in XAMPP Control Panel.
3. Open http://localhost/phpmyadmin
4. Click Import, choose database/timetable.sql from this folder, then click Go.
5. Open http://localhost/AI_Capstone/ in Chrome.
6. Open the same folder in VS Code to edit the source files.

Database defaults are configured in backend/config.php:
Host: localhost
Database: ai_timetable
Username: root
Password: blank

If your MySQL root account has a password, update $password in backend/config.php.

The Genetic Algorithm and Simulated Annealing are educational prototype implementations.
They optimize conflicts involving faculty, batch and room in a Monday-Friday, six-period week.
This is a local demonstration, not a production university scheduling platform.
