# Blood Bank Management System (BBMS)

A simple web application for a blood bank: register donors, record donations,
keep blood stock with expiry dates, take requests from hospitals and issue
compatible blood.

Built with PHP 8, MySQL/MariaDB, HTML and CSS. No framework, no outside library.

## How to run (XAMPP on Windows)

1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy the `bloodbank` folder to `C:\xampp\htdocs\`.
3. Open http://localhost/phpmyadmin, click **Import**, choose
   `bloodbank/database/bloodbank.sql` and press **Go**.
   (This creates the `bloodbank` database with sample data.)
4. Open http://localhost/bloodbank in the browser.

If your MySQL root user has a password, put it in `config/db.php`.

If MySQL does not start in XAMPP, another program may be using port 3306.
Stop that program or change the port in XAMPP and in `config/db.php`.

## Before the demo

The sample blood bags get their dates from the day you import the database.
Import `database/bloodbank.sql` again the day before the defence, so the
dashboard shows fresh stock, one bag about to expire and one expired bag.

Good order for the demo:

1. Log in as admin and look at the dashboard.
2. Donors > Add Donor: register a new donor.
3. Donations: choose Ram Bahadur Thapa. He is refused (gave blood 40 days ago).
4. Donations: choose the new donor, enter hemoglobin 13.5 and save.
5. Requests: open the request for Dipak Khadka (B+, 2 units) and press Issue.
6. Open Blood Stock and Reports.

## Logins

| Role  | Username | Password |
|-------|----------|----------|
| Admin | admin    | admin123 |
| Staff | staff    | staff123 |

Change these passwords from **Change Password** (top right) after the first login.

## Modules

| File | What it does |
|------|--------------|
| login.php / logout.php | Login with hashed password, logout |
| dashboard.php | Stock by group, pending requests, expiring units |
| donors.php, donor_form.php | Add, edit, search and delete donors |
| donations.php | Record a donation after the eligibility check |
| stock.php | View bags, filter, discard expired bags |
| requests.php, issue.php | Hospital requests and issuing blood |
| search.php | Find eligible donors for a patient's group |
| reports.php | Collected, issued, discarded and stock by group |
| users.php | Admin creates staff accounts |
| password.php | Any user changes own password |

## Three main algorithms (includes/functions.php)

1. **Compatibility check** `can_receive()`: a recipient can take red cells only if
   every antigen (A, B, Rh D) in the donor's blood is also in the recipient's.
2. **Donor eligibility** `donor_eligibility()`: age 18-60, weight at least 45 kg,
   hemoglobin at least 12.5 g/dL, and 90 days since the last donation.
3. **FEFO allocation** `allocate_units()`: uses the exact group first, then other
   compatible groups (O- last), and inside each group the bag that expires first.

## Folder structure

```
bloodbank/
├── assets/style.css
├── config/db.php
├── database/bloodbank.sql
├── includes/ (functions.php, header.php, footer.php)
└── *.php pages
```
