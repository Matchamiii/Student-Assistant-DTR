STUDENT ASSISTANT DTR AND ATTENDANCE MONITORING SYSTEM
PHP + MySQL starter project for XAMPP

REQUIREMENTS
- XAMPP with Apache, MySQL, PHP 8.0+
- Web browser
- Visual Studio Code (optional)

INSTALLATION
1. Extract Student_Assistant_DTR_System.zip.
2. Copy the Student_Assistant_DTR_System folder into:
   C:\xampp\htdocs\
3. Open XAMPP Control Panel. Start Apache and MySQL.
4. Open http://localhost/phpmyadmin
5. Click Import, select database.sql from this project, then click Import/Go.
   (It is safe to import again on an existing database; your records are kept.)
6. Open config.php and check the database settings. Default XAMPP settings:
   host localhost, database student_assistant_dtr, username root, password blank.
7. Log in at http://localhost/Student_Assistant_DTR_System/login.php
   Username: admin
   Password: Admin@12345
   Change it right away using the "Password" link at the top.
8. Student assistants register at register.php (link on the login page).
9. Approve or reject registrations in User Accounts.
10. Assign schedules before student assistants use Time In.

IMPORTANT NOTES
- The timezone is set to Asia/Manila in config.php.
- Attendance uses the server's date and time.
- Late detection compares the actual time-in with the scheduled start time.
- Absences are not automatically generated in this starter version; an admin should verify
  scheduled days and mark absences through a future enhancement.
- Reports can be printed or saved as PDF using the browser print dialog.
- The starter system includes prepared SQL statements and password hashing, but it should
  receive additional testing, login attempt limits, password reset, access auditing, and deployment
  hardening before use with real student data.
- A student assistant login must be linked to a Student record.
