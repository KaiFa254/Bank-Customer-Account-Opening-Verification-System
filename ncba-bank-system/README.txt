NCBA Bank Customer Management System
====================================

Overview
--------
A comprehensive web-based customer management system designed for NCBA Staff to 
efficiently manage customer registrations, track customer data, and generate analytical reports.

Quick Setup Guide
-----------------------------

Step 1: Install Prerequisites
- Install XAMPP (Windows) or MAMP (Mac)
- Ensure PHP 7.4+ and MySQL 8.0+ are available
- Use a modern web browser (Chrome, Firefox, Safari, or Edge)

Step 2: Deploy Project Files
- Extract the project folder to your web server directory:
  - XAMPP: C:\xampp\htdocs\ncba-bank-system\
  - MAMP: /Applications/MAMP/htdocs/ncba-bank-system/
- Maintain the complete folder structure as provided

Step 3: Import Database (Easy Method)
- Start Apache and MySQL services in XAMPP/MAMP
- Open phpMyAdmin: http://localhost/phpmyadmin
- Click "Import" tab
- Choose the provided SQL file (ncba_database.sql)
- Click "Go" to import all tables and data
- Database 'authent' will be created automatically

Step 4: Configure Upload Directories
The system will automatically create required upload directories.


Step 5: Access the System
- Open browser: http://localhost/ncba-bank-system/login.php
- Login with default credentials:
  Username: kirogo
  Password: admin123

Database Information
-------------------
- Database Name: authent
- Pre-configured with:
  - Complete table structure
  - Default admin user
  - Sample data


Features
--------

🔐 Authentication & Security
- Secure login system with session management
- Role-based access control
- Automatic logout and session protection

📊 Dashboard
- Real-time statistics and metrics
- Interactive charts and analytics
- Quick overview of customer base
- Performance insights and trends

👥 Customer Management
- Complete customer onboarding with personal information
- Dual signature capture (upload photo or digital pad)
- Passport photo upload with validation
- Automatic account number generation
- Temporary PIN creation
- Advanced search across multiple fields
- Comprehensive customer listing

📈 Analytics & Reporting
- Customer status distribution charts
- Registration trends analysis
- Monthly growth metrics
- Performance insights and KPIs

Technical Stack
---------------

Frontend
- HTML5 with semantic markup
- CSS3 with custom variables and responsive design
- JavaScript for interactive features
- Bootstrap 5 for UI components
- Font Awesome for icons
- Chart.js for data visualization

Backend
- PHP for server-side processing
- MySQL for database management
- Session-based authentication


Default Login Credentials
-------------------------
Username: kirogo
Password: admin123


Troubleshooting
---------------

Issue: Database Connection Error
Solution: Verify database credentials in connection files match your local setup:
- Default: localhost, root, (empty password for XAMPP / "root" for MAMP)

Issue: File Upload Errors
Solution:
- Check upload directories exist and have write permissions
- Verify php.ini settings:
  file_uploads = On
  upload_max_filesize = 2M
  post_max_size = 8M

Issue: Login Not Working
Solution:
- Re-import the SQL database file
- Ensure sessions are enabled in PHP
- Check browser cookies are enabled



Limitations and Assumptions
---------------------------


- I assummed that the staff does not need to be registered as this is done automatically while being hired.

- Changes would need to be made incase where i am given the rights to access IPRS, ID system, KRA and the DataGear
for secure verification and validation

- Improvements need to be made in:
            - integrating the phone numbers and emails for customers to recieve the the welcome text,
             account number and temporary pin
             - Allow opening of joint accounts



Support
-------
For technical support:
1. Check that all prerequisites are installed
2. Verify database import was successful
3. Ensure file permissions are correct
4. Contact development team if issues persist

Quick Reference URLs
-------------------
Main Login: http://localhost/ncba-bank-system/login.php

phpMyAdmin: http://localhost/phpmyadmin

---
NCBA Bank Customer Management System
Streamlining Banking Operations Since 2024