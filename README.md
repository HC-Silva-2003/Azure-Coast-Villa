# Azure Coast Villa – Room Booking System

## 1. Project Overview
Azure Coast Villa is a dynamic web-based villa and room booking system developed for the IT1208 Web Technologies Continuous Assessment 2 (2026). Visitors can explore accommodation, registered guests can submit and review booking requests, and administrators can manage rooms and reservations.

## 2. Technologies Used
- HTML5 – page structure
- CSS3 – styling and responsive layouts
- JavaScript – client-side interactions and form assistance
- PHP – server-side processing, sessions and database operations
- MySQL – relational data storage
- XAMPP – local Apache and MySQL environment
- MySQL Workbench – database inspection and management

## 3. Main Features
### Visitor and Guest
- Villa home page with introduction, navigation and booking links
- Room listing and room information
- Guest registration, login and logout
- Session-based guest access
- Availability search using dates and guest count
- Booking request with server-side date, guest-count and price validation
- My Bookings page with booking details and status
- Cancellation of eligible pending bookings

### Administrator
- Admin-only dashboard and booking statistics
- View and manage customer bookings
- Confirm or cancel reservations
- Prevent confirmation of overlapping confirmed reservations
- Add, view, edit and delete room records
- Reports and analytics, including booking status, monthly revenue and room performance
- Print report option

## 4. Software Requirements
- Windows 10/11 (or another OS that supports XAMPP)
- XAMPP with Apache, PHP and MySQL/MariaDB
- MySQL Workbench (recommended)
- Modern web browser
- Code editor such as Visual Studio Code

## 5. Installation and Configuration
1. Install and open XAMPP.
2. Start Apache and MySQL.
3. Copy the `CoastalVilla` folder into `C:\xampp\htdocs\`.
4. Open MySQL Workbench and connect to your local MySQL server.
5. Execute `db_structure.sql` to create the `coastal_villa_db` database, tables and sample room records.
6. Open `includes/db.php` and enter your local MySQL username and password. The database name should remain `coastal_villa_db` and the default port is `3306`.
7. Ensure the database connection settings match your local MySQL configuration.
8. Open `http://localhost/CoastalVilla/` in a browser.

## 6. Database Design
The database contains three related tables:
- `users` – guest and administrator accounts; primary key `user_id`.
- `rooms` – room name, type, description, price, maximum guests, status and image; primary key `room_id`.
- `bookings` – guest, room, dates, guest count, total amount and booking status; primary key `booking_id`.

`bookings.user_id` references `users.user_id`, and `bookings.room_id` references `rooms.room_id`.

## 7. Sample Login Credentials
- **Guest:** Register a new account through the website and use the email and password created during registration.
- **Administrator:** Use the administrator account created in the local database. Verify the account's email and password on the demonstration computer before the demonstration. Do not store a real personal password in this README or a public repository.

## 8. Testing Performed
During development, the guest booking list, booking status display, admin dashboard, admin booking management, reports and browser print preview were exercised. Before final submission, test registration and login on the submission computer, run an availability search, create a booking, verify guest cancellation, test admin room CRUD and confirm that overlapping confirmed reservations cannot be confirmed.

## 9. Security and Good Practices
- Passwords are stored using PHP `password_hash()` and checked using `password_verify()`.
- Prepared statements are used for database operations involving user input.
- Administrator pages are restricted to sessions with the `admin` role.
- Guest booking records are retrieved using the logged-in guest's user ID.
- Server-side validation is applied to important booking values.
- CSRF tokens protect booking submission and administrator booking-management actions.
- Keep local database passwords private and do not commit them to a public GitHub repository.

## 10. Generative AI Declaration
Generative AI tools were used as a support resource during development for code explanations, debugging and documentation preparation. The student is responsible for reviewing, testing and understanding the submitted implementation.

## 11. Author Details
- Course: IT1208 – Web Technologies
- Assessment: Continuous Assessment 2 – Take-Home Assignment 2026
- Project: Azure Coast Villa – Room Booking System
- Student Name: P.G.A.Kaushalya
- Registration Number: 24IT0481
