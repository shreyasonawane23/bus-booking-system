Transit Booking System — Rebuilt Edition

How to run:
1. Extract this folder inside C:\xampp\htdocs\
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin.
4. Import database/bus_reservation.sql into MySQL.
5. Make sure includes/db.php matches your MySQL username and password.
6. Open: http://localhost/<project-folder>/

Default admin login:
Username: admin
Password: admin123

Notes:
- User login is created through register.php.
- Payment flow is demo-friendly and uses Razorpay checkout script, then writes both booking and payments table status.
- Ticket download uses Dompdf al# Bus Booking System

A web-based bus reservation application built using PHP and MySQL. The system allows users to search for buses, select seats, make bookings, complete payments through Razorpay, and download booking tickets. It also provides an administrative panel for managing bus operations.

## Features

### User Module
- User registration and login.
- Search buses based on source, destination, and travel date.
- View available buses and schedules.
- Select seats and enter passenger details.
- Book bus tickets.
- Make payments through Razorpay Checkout.
- View booking history and payment status.
- Cancel bookings.
- Download tickets in PDF format.

### Admin Module
- Admin authentication.
- Dashboard with booking, user, bus, schedule, and payment statistics.
- Add and delete buses.
- Add and delete routes.
- Add and delete schedules.
- View and manage bookings.
- View registered users.

### Payment Integration
- Razorpay Test Mode integration.
- Server-side Razorpay Order creation.
- Razorpay Order ID storage in MySQL.
- Payment signature verification using HMAC-SHA256.
- Server-side payment status and amount verification.
- Booking confirmation only after successful payment verification.
- Ticket downloads restricted to paid and confirmed bookings.

## Tech Stack

![alt text](image.png)

## Project Structure

![alt text](image-1.png)

## Prerequisites

Install the following before running the project:

- XAMPP
- PHP (compatible with the included Dompdf version)
- MySQL / MariaDB
- A modern web browser
- Razorpay Test Mode API credentials

## Installation and Setup

### 1. Clone the repository

git clone <YOUR_REPOSITORY_URL>


Alternatively, download the repository as a ZIP file.

### 2. Move the project into htdocs

Place the extracted project inside:

C:\xampp\htdocs\bus_booking_system


### 3. Start Apache and MySQL

Open XAMPP Control Panel and start:

- Apache
- MySQL

### 4. Create the database

1. Open phpMyAdmin:

   `http://localhost/phpmyadmin`

2. Create a database named:

   `bus_reservation`

3. Select the database.
4. Open the Import tab.
5. Import the SQL file from:

   `database/bus_reservation.sql`

### 5. Configure the database connection

Open:

`includes/db.php`

Configure the database host, database name, username, and password according to your local MySQL setup.

### 6. Configure Razorpay Test Mode

Create Razorpay Test Mode API credentials through the Razorpay Dashboard.

Keep the private configuration file outside the project directory and web root.

Example local configuration:


C:\xampp\private\razorpay_config.php


The file should define:


<?php
define('RAZORPAY_KEY_ID', 'YOUR_TEST_KEY_ID');
define('RAZORPAY_KEY_SECRET', 'YOUR_TEST_KEY_SECRET');


The application loads these credentials through `includes/razorpay.php`.

**Important:** Never commit your Razorpay Key Secret or private configuration file to GitHub. Use Test Mode credentials for local testing.

### 7. Run the application

Open:

`http://localhost/bus_booking_system/`

Register a user account or log in using an existing account.

The admin panel can be accessed through the Admin Login option on the homepage.

## Application Workflow

![alt text](image-2.png)

## Payment Workflow

The application integrates Razorpay Checkout using its Test Mode environment.

1. The PHP backend creates a Razorpay Order.
2. The returned Order ID is stored in the payments table.
3. Razorpay Checkout is opened using the Order ID.
4. After checkout, Razorpay returns the payment ID, order ID, and signature.
5. The backend verifies the payment signature.
6. The backend retrieves payment details from Razorpay and checks the amount and captured status.
7. The payment and booking records are updated in a database transaction.
8. A ticket can be downloaded only after successful payment verification.

Test Mode transactions are simulated and do not transfer real money.

## Database Overview

The application uses a MySQL relational database containing eight main tables:

- `users` – Registered user information.
- `admin` – Administrator accounts.
- `buses` – Bus details.
- `operators` – Bus operator information.
- `routes` – Travel routes.
- `schedules` – Bus schedules, fares, and availability.
- `bookings` – Passenger and booking information.
- `payments` – Payment records and Razorpay transaction references.

## Current Limitations

The following functionality is not included in the current version:

- Live bus tracking is not implemented; the tracking section is a placeholder for a future version.
- Route and schedule editing functionality is not available; records can be added and deleted.
- Razorpay is configured for Test Mode, not live transactions.
- The application is intended for local demonstration and academic project use, not production deployment.

## Future Enhancements

- Live bus tracking and GPS integration.
- Route and schedule editing.
- Improved seat availability and reservation handling.
- Enhanced account validation and security.
- Production-ready payment gateway configuration.
- Improved booking and cancellation workflows.

## Security Considerations

- Passwords are stored using PHP password hashing.
- Database queries use PDO prepared statements.
- Razorpay payment signatures are verified on the server.
- Private API credentials are excluded from version control.
- Ticket downloads require a paid payment record and confirmed booking.

## Disclaimer

This project was developed as an academic group project. Razorpay Test Mode is used for payment simulation. No real financial transactions are performed through the current configuration.
ready included in the project.
