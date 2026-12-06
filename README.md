# Metapherine — Corporate Website & Contact Enquiry Backend

A multi-page corporate website interface for Metapherine, with home, company, products, and contact sections. The project now includes a PHP/MySQL contact-enquiry workflow while retaining the existing HTML/CSS/JavaScript pages.

> **Status:** Existing static corporate website plus a new PHP/MySQL contact form. Enquiries are stored in MySQL; the application does not send email notifications or provide an admin inbox yet. A clean-environment runtime test is still required.

## Technology stack

### Frontend
- HTML5 and CSS3
- JavaScript
- Bootstrap 5.3 on the new contact page
- Google Fonts and Font Awesome

### Backend
- PHP 8.1+
- MySQL 8+
- MySQLi prepared statements

## Features

- Corporate home, about, and product pages
- Responsive Bootstrap contact page
- Contact enquiry form with server-side validation
- Session-based CSRF token
- Honeypot field and simple session cooldown
- Prepared SQL statement for message persistence
- UTF-8 database connection and escaped output

## Structure

```text
index.html
about.html
products.html
contact.html             # original static contact page
contact.php              # backend-enabled contact form
config/database.php
database/schema.sql
meta.png
meta2.png
```

## Local setup

1. Install XAMPP with PHP 8.1+ and MySQL.
2. Place the repository inside the XAMPP `htdocs` directory.
3. Start Apache and MySQL.
4. Import `database/schema.sql` using phpMyAdmin.
5. Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the PHP environment. Defaults target a standard local XAMPP database.
6. Open `http://localhost/Metapherine/contact.php` through Apache.

Do not commit real database credentials.

## Data handling and security

- SQL values are parameterized with MySQLi prepared statements.
- The form validates fields on the server.
- A session-bound CSRF token is checked before insert.
- The application stores names, email addresses, optional company names, and message content. Use synthetic data while testing.
- The form does not currently send email, and no admin access-control layer is provided. Do not deploy it publicly until retention, authorization, spam controls, and privacy requirements are reviewed.

## Next improvements

- Route existing navigation links to `contact.php`.
- Add automated PHP tests and a database integration test.
- Add an authenticated admin inbox or an approved email delivery service.
- Add privacy/retention controls and production session-cookie settings.
- Migrate the remaining static pages to shared Bootstrap components and shared CSS.

## Project status

**Status:** Static corporate website with an initial PHP/MySQL enquiry backend. Not production-ready.
