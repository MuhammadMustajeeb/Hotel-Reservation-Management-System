GRAND HAVEN HOTEL — HOTEL RESERVATION MANAGEMENT SYSTEM
DBMS LAB PROJECT | PHP + MYSQL + HTML + CSS + JAVASCRIPT

============================================================
1. REQUIREMENTS
============================================================
- XAMPP (Apache and MySQL)
- A modern browser (Chrome, Firefox, Edge)
- PHP 8+ recommended
- MySQL / MariaDB included with XAMPP

============================================================
2. INSTALLATION (FOLLOW IN ORDER)
============================================================
1. Extract the ZIP file.
2. Copy the complete folder named:
      Hotel_Reservation_Management_System
   into:
      C:\xampp\htdocs\
   (Your final folder path should be:
      C:\xampp\htdocs\Hotel_Reservation_Management_System\)

3. Open XAMPP Control Panel.
4. Start Apache and MySQL. Both should show as running.
5. Open phpMyAdmin:
      http://localhost/phpmyadmin
6. Click the Import tab.
7. Choose the file schema.sql from this project folder.
8. Click Import / Go and wait for the success message.
   This creates hotel_reservation_db and all six tables,
   and inserts demo room types and rooms.

9. Open the project:
      http://localhost/Hotel_Reservation_Management_System/

10. Open the admin panel:
      http://localhost/Hotel_Reservation_Management_System/admin.php

============================================================
3. DEMO ADMIN LOGIN
============================================================
Username: admin
Password: admin123

Change the demo password before using this outside a classroom.
This is a university demonstration project, not a production hotel
system. Do not use real customer or payment-card information.

============================================================
4. IF YOUR MYSQL ROOT PASSWORD IS NOT BLANK
============================================================
Open db.php and change:
  $user = 'root';
  $pass = '';
Use the MySQL username/password configured in your XAMPP installation.

============================================================
5. TEST THE PROJECT
============================================================
A. Open the home page and scroll to Rooms.
B. Choose check-in and check-out dates.
C. Click "Check room availability".
D. Select a room and complete customer details.
E. Click "Confirm reservation".
F. Save the booking code shown after successful booking.
G. Use "Find your reservation" and enter that booking code.
H. Open Admin Portal and sign in.
I. View the reservation, update its status, inspect rooms and payments.
J. Add a room or record an additional payment to demonstrate admin operations.

To test the date-overlap rule:
- Make a reservation for room 101 for a date range.
- Check availability for another booking whose dates overlap that range.
- Room 101 should not appear.
- A booking that starts on the previous booking's checkout date is allowed.

============================================================
6. FILE GUIDE
============================================================
index.php   Public hotel website and reservation form
style.css   Website and dashboard design
script.js   Browser-side interactions and API requests
db.php      PDO database connection
api.php     Availability, booking and lookup SQL operations
admin.php   Admin login, dashboard, reservation/room/payment management
schema.sql  Database, six tables, relationships and demo records
DBMS_VIVA_AND_DEMO.txt   Demonstration plan and viva preparation
SQL_QUERIES_GUIDE.txt    Important SQL queries with explanations
ER_DIAGRAM.txt           ER diagram and relational schema

============================================================
7. IMPORTANT NOTES
============================================================
- Prices are sample Pakistani Rupee (PKR) values.
- This project records a payment entry for demonstration; it does
  not connect to a real payment gateway.
- Cash is recorded as Pending. Other selected methods are marked
  Paid for this academic demo.
- Room availability is calculated from reservation date ranges.
- Cancelled reservations do not block room availability.
- Never expose db.php or database credentials on a public server.
