# POTHIK

POTHIK is a bus ticket booking website for Bangladesh. Passengers can search trips, choose seats and pay. The admin, accounts and driver panels manage the rest.

It is a university course project made with plain PHP and the MVC structure, without a framework.

## Features

| User | What they can do |
|---|---|
| Passenger | Search trips, choose seats, pay, see tickets, cancel bookings, send complaints |
| Driver | See assigned trips and passengers, start and complete trips, report issues |
| Accounts | Check payments, make refunds, add expenses, change fares, see reports |
| Admin | Manage users, drivers, vehicles, routes, trips, bookings, complaints, notices and settings |

## Technology

- PHP 8.2 and MySQL (mysqli)
- HTML, CSS and JavaScript
- Ajax and JSON
- XAMPP

## Folder structure

```
POTHIK/
├── Controler/   reads and checks the forms, index.php opens the right page
├── Model/       works with the database, db.php is the connection
└── View/        HTML pages, CSS and JavaScript
```

## How to run

1. Install XAMPP, then start **Apache** and **MySQL**.
2. Open a terminal in the XAMPP `htdocs` folder and download the project:

   ```
   git clone https://github.com/Fardin-islam10/POTHIK.com----PHP-project-.git pothik
   ```

3. Open this link one time. It creates the `bahon` database, the tables and the sample data:

   http://localhost/pothik/Model/setup.php

4. Open the website:

   http://localhost/pothik/Controler/index.php

The database user is `root` with no password, which is the XAMPP default. If yours is different, change it in `Model/db.php` and `Model/setup.php`.

## First steps

- **Passenger:** register a new account and log in.
- **Driver:** register as a driver, then wait for the admin to approve the account.
- **Accounts:** the admin adds accounts staff on the Users page.
- The sample trips are in the past. Log in as admin and add a trip with a future date to test booking.

## Security

- Passwords are saved as hashes with `password_hash()`
- SQL runs with prepared statements
- Output is escaped with `htmlspecialchars()`
- Every panel checks the role of the logged-in user
- Users are logged out after 15 minutes without activity
- Forms are checked in JavaScript and again in PHP

## Ajax and JSON

On the Register page, JavaScript sends the email to PHP without reloading the page. PHP replies in JSON, and the page shows if the email is already registered.

## Team

| Part | GitHub |
|---|---|
| Login, register, admin | Fardin-islam10 |
| Passenger | dip560 |
| Driver | rudrachandra2023-sketch |
| Accounts | marsNuB |
