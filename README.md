# MediQuick Pharmacy

A PHP + MySQL online pharmacy web application built for the **Web Application Development (CSE4206)** coursework at ICBT Campus / Cardiff Metropolitan University.

MediQuick lets customers browse medicines, manage a cart, upload a prescription where required, verify their account/login with an email OTP, place an order, and track it. Staff and administrators get a dashboard for products, prescriptions, orders, users and inquiries.

> **Demo / coursework project:** payments are simulated, emails use PHP's `mail()` and there is no automated test suite. Read the [Security notes](#security-notes) and [Known limitations](#known-limitations) before deploying anywhere public.

---

## Features

### Customers
- Browse the product catalogue with search, category filter and stock badges
- Register, log in and recover a password with a 6-digit OTP verification step
- Cart with quantity controls and stock validation
- Checkout with delivery address, **mock card form** or Cash on Delivery
- Prescription upload for prescription-only medicines (JPG, PNG or PDF)
- Order history, order details and cancellation while an order is still pending
- Profile editing and password change
- Static pages: About, Contact, FAQs, Health Tips

### Staff
- View and progress orders (`pending` → `approved` → `processing` → `completed`, or `cancelled`)
- Review and approve/reject uploaded prescriptions
- Add, edit, delete products and upload product images
- Reply to customer inquiries

### Admin
- Manage users and roles (customer / staff / admin)
- User counts, product counts, order counts and pending-order overview
- All staff-level order, prescription and product management actions

---

## Technology stack

| Layer | Technology |
|---|---|
| Backend | PHP (procedural, `mysqli`), sessions |
| Database | MySQL / MariaDB (`mediquick_db`) |
| Frontend | HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, vanilla JavaScript |
| Local server | XAMPP (Apache + MySQL) recommended |

No Composer or npm dependencies are required.

---

## Project structure

```text
MediQuick-Pharmacy/
├── admin/
│   └── dashboard.php              # Admin panel (users, overview, management)
├── staff/
│   └── dashboard.php              # Staff panel (orders, prescriptions, products, inquiries)
├── assets/
│   ├── css/style.css              # Custom neon/gold theme over Bootstrap
│   ├── js/main.js                 # Password toggles and small UI helpers
│   └── uploads/
│       ├── .htaccess              # Blocks script execution in upload folders
│       ├── products/              # Product SVG placeholders + uploaded images
│       └── prescriptions/         # Customer prescriptions (git-ignored)
├── database/
│   └── mediquick.sql              # Schema + demo seed data
├── includes/
│   ├── db.php                     # Database connection (env-var overridable)
│   ├── functions.php              # Helpers: input cleaning, OTP, cart count, etc.
│   ├── header.php                 # Shared navbar/layout header
│   └── footer.php                 # Shared footer + scripts
├── storage/
│   ├── .gitkeep                   # Keeps the empty directory in Git
│   └── .htaccess                  # Denies all web access (OTP log lives here locally)
├── index.php, products.php, product.php, cart.php, checkout.php
├── login.php, signup.php, verify.php, forgot_password.php, reset_password.php
├── orders.php, receipt.php, profile.php, logout.php
├── about.php, contact.php, faq.php, health-tips.php
├── .gitignore
└── README.md
```

---

## Installation

### Requirements
- PHP 8.0+ with `mysqli` and `fileinfo` extensions
- MySQL 5.7+ / MariaDB 10.4+
- Apache with `.htaccess` overrides enabled (default in XAMPP)

### Steps

1. **Get the code into your web root**

   ```bash
   git clone https://github.com/Ridma-kithara/MediQuick-Pharmacy.git
   ```

   For XAMPP, copy the folder to `C:\xampp\htdocs\mediquick` (or clone directly there).

2. **Start Apache and MySQL** in the XAMPP Control Panel.

3. **Create and seed the database**

   - Open <http://localhost/phpmyadmin>, choose **Import**, and import `database/mediquick.sql`.
   - Or from the command line:

     ```bash
     mysql -u root < database/mediquick.sql
     ```

   This creates `mediquick_db` and inserts demo users, ten products and sample reference data.

4. **Configure the database connection (optional)**

   `includes/db.php` defaults to XAMPP's out-of-the-box credentials:

   | Variable | Default |
   |---|---|
   | `MEDIQUICK_DB_HOST` | `localhost` |
   | `MEDIQUICK_DB_USER` | `root` |
   | `MEDIQUICK_DB_PASS` | *(empty)* |
   | `MEDIQUICK_DB_NAME` | `mediquick_db` |

   Set the matching environment variables in Apache if your MySQL credentials differ. Do not commit real credentials.

5. **Open the application:** <http://localhost/mediquick/>

### Demo accounts

Seed data in `database/mediquick.sql` creates these local demo accounts:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@mediquick.lk` | `admin123` |
| Staff | `staff@mediquick.lk` | `staff123` |

Change or remove these accounts before any real deployment.

### Email OTP in local development

Login, signup and password reset send a 6-digit OTP to the user's email through PHP `mail()`. A default XAMPP install normally cannot send mail, so local testing supports an explicit opt-in:

```apache
# httpd.conf / vhost — LOCAL DEVELOPMENT ONLY
SetEnv MEDIQUICK_DEV_MODE "1"
```

When `MEDIQUICK_DEV_MODE=1`, the OTP is appended to `storage/otp_log.txt` (git-ignored, blocked from the web by `storage/.htaccess`) **without** the recipient email address. With the variable unset/0 — the default — nothing is written to that file.

> Never enable `MEDIQUICK_DEV_MODE` on a public server. The file it creates contains live OTP codes.

---

## Database design

`database/mediquick.sql` creates six tables:

| Table | Purpose |
|---|---|
| `users` | Customers, staff and admins; bcrypt password hashes, role, OTP + expiry, verification flag |
| `products` | Catalogue with category, price, stock, description, image, `requires_prescription` |
| `prescriptions` | Uploaded prescription file path, notes, review status and reviewer |
| `orders` | Order header: user, total, payment method, delivery address, prescription, status |
| `order_items` | Products, quantity and captured price per order |
| `inquiries` | Contact-form messages, reply and status |

Foreign keys cascade user deletions to orders/prescriptions and keep order items tied to their order.

---

## Usage walkthrough

1. Open `signup.php`, create a customer account and verify the OTP (or log in with an existing account).
2. Browse **Products**, add items to the cart, then open **Cart** and proceed to **Checkout**.
3. If the cart contains a prescription medicine, upload a JPG/PNG/PDF prescription.
4. Choose **Card** (validated mock form — nothing is charged) or **Cash on Delivery**, then place the order.
5. Log in as staff (`staff@mediquick.lk`) to review orders and prescriptions, or as admin to manage users.
6. Customers can cancel a pending order from **My Orders**.

---

## Testing

There is no automated test suite in this coursework repository. Manual smoke checks after setup:

- [ ] Sign up, verify OTP, log in and log out
- [ ] Add a prescription-only item and confirm checkout requires a prescription upload
- [ ] Confirm non-image/PDF files are rejected by the upload check
- [ ] Place a Cash on Delivery order and see stock decrease
- [ ] Cancel a pending order and see stock restored
- [ ] Staff can progress an order and approve a prescription
- [ ] Admin can create/update/delete a user (the demo admin cannot delete itself in the UI)

---

## Security notes

- Passwords are stored with `password_hash()` (bcrypt) and verified with `password_verify()`.
- All dynamic output is escaped with `htmlspecialchars()`; SQL inputs use `mysqli_real_escape_string()` and integer casts.
- Uploaded prescriptions are validated by extension and detected MIME type, stored under random file names, and placed in an upload directory that is blocked from executing scripts by `assets/uploads/.htaccess`.
- `storage/` is denied from the web by `storage/.htaccess`; OTP logging is disabled unless `MEDIQUICK_DEV_MODE=1`.
- A file named `storage/otp_log.txt` containing a personal email address and a 6-digit OTP was previously committed here. It was removed from the current tree **and from every commit in this repository's rewritten history** (force-pushed on 24 Dec 2026); it is now git-ignored. **GitHub may still keep the old unreachable commits/objects reachable by their old commit SHAs or in cached views for a period after a force-push** — contact GitHub Support if immediate purging is required. The OTP was valid for only 10 minutes and must be treated as compromised.
- This is a coursework application: it has **no CSRF tokens** on forms, no rate limiting on login/OTP attempts beyond a 30-second resend pause on the verification page, and card details are never sent to a real payment gateway (they are only validated client side and discarded server side).

## Known limitations

- Email delivery depends on PHP `mail()`; there is no SMTP library configured.
- Stock/order placement is not wrapped in a database transaction, so two simultaneous checkouts could race on the last item.
- OTP codes are stored as plain 6-digit values in `users.verification_code` until they expire or are cleared.
- Prescriptions are viewable by staff/admin through a direct link and have no virus scanning or image re-encoding.
- Forgot-password emails reveal account existence through redirect behaviour (the OTP page is shown only for registered emails).
- The seeded admin/staff accounts and bcrypt hashes are public demo data and must be removed in a real deployment.
- No automated tests, CI or screenshot gallery are included.

## Future improvements

- Move to prepared statements throughout and add CSRF tokens
- Add SMTP mail delivery and rate limiting on OTP requests
- Wrap checkout (order + items + stock update) in a transaction
- Add prescription expiry/download authorization instead of a direct file URL
- Add an automated PHPUnit test suite and GitHub Actions workflow

---

## Credits and license

Coursework project for **CSE4206 Web Application Development**, ICBT Campus / Cardiff Metropolitan University (Batch 139). Contributors are recorded in the Git history.

No open-source license is granted at this time; the code is shared for portfolio and educational review only. Please contact the repository owner before reusing any part of it.
