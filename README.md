# Fee Tracker

A small app for a coaching centre to track student fees. Staff add students, record payments and see
what is still pending. Each payment sends a receipt by email.

**Stack:** Laravel 13 REST API, MySQL 8, Sanctum, React 19 with Vite.

Built with AI assistance. I made and reviewed the design decisions.

## Features

- Login with two roles. Admin and staff can do everything except delete: only admin can delete a student.
- Students: add, edit, search and pagination.
- Payments with amount, date and method. A payment can never be more than the pending balance.
- Receipt email sent by a queued job.
- Dashboard: total students, collected this month and total pending.

## Screenshots

All names, emails and phone numbers are fake.

**Dashboard**

![Dashboard with three totals](docs/screenshots/dashboard.jpg)

**Students**

![Student list with search and balances](docs/screenshots/students.jpg)

**Student and payments**

![Student page with balance, payment form and payment list](docs/screenshots/student.jpg)

**On a phone**

<img src="docs/screenshots/phone.jpg" alt="Student page on a phone" width="300">

## Setup

You need PHP 8.3 or newer, Composer, Node 20.19+ or 22.12+, and MySQL 8.

**1. Get the code and create two databases.** The second one is only for tests.

```sh
git clone https://github.com/forarif/fee-tracker.git
cd fee-tracker
mysql -u root -p -e "CREATE DATABASE fee_tracker; CREATE DATABASE fee_tracker_test;"
```

**2. Set up the API.**

```sh
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

If your MySQL user is not `root` with an empty password, change `DB_USERNAME` and `DB_PASSWORD` in `.env`.
Then create the tables and the fake data:

```sh
php artisan migrate --seed
```

**3. Install the React app.**

```sh
cd ../frontend
npm ci
```

**4. Start everything.** Use three terminals:

| Folder | Command | What it does |
|---|---|---|
| `backend` | `php artisan serve` | API on port 8010 |
| `backend` | `php artisan queue:work` | Sends the receipt emails |
| `frontend` | `npm run dev` | React app on port 5180 |

Open http://localhost:5180 and log in. These demo users are fake and only for local use:

| Role | Email | Password |
|---|---|---|
| Admin | admin@example.com | password |
| Staff | staff@example.com | password |

Emails are not really sent. They are written to `backend/storage/logs/laravel.log`.

If pages feel slow, turn on OPcache in your `php.ini`. On my PC it cut an API request from about 0.3 to 0.07 seconds.

## Tests

```sh
cd backend
php artisan test
```

There are 15 feature tests for login, roles, students, payment rules, balances, the queued receipt and the
dashboard. They use the `fee_tracker_test` database, so your own data is safe. They run on MySQL, not SQLite,
because the app depends on MySQL row locks.

## Key decisions

**Why service classes?** Controllers only check permission, call a service and return a resource. The money
rules live in `PaymentService` and `StudentService`, so a command or another endpoint would follow the same
rules.

**Why a row lock on payments?** Two people can record a payment for the same student at the same moment. Both
requests would see the same pending balance, and both would pass the check. So the service starts a
transaction and locks the student row first. The second request waits, then sees the new balance. Changing
the total fee and deleting a student use the same lock.

I checked this with separate processes paying the full ₹1,000 fee together. Without the lock, both payments
were saved. With it, the second one was rejected. This was a manual check and is not part of the test suite.

**Why is the email queued?** Sending email is slow and can fail. The payment is saved straight away, and a
worker sends the receipt with up to 3 tries. The job is queued only after the database commit, so nobody gets
a receipt for a payment that was rolled back. If the server stopped in the moment between the commit and the
queue, that receipt would be lost, but the payment would be safe.

**Why whole paise?** Decimal numbers in code can give rounding errors. ₹1,500.50 is stored as `150050`, and
both PHP and JavaScript convert it without decimal maths.

**Why is the balance not stored?** Paid and pending are always calculated from the payments, in the same query
as the student list. A stored balance could go out of sync.

**Why cookies and not tokens?** The React app uses Sanctum's session cookie. JavaScript cannot read it, so an
injected script cannot steal it. CSRF protection is on, and login is rate limited.

**Search trade-off.** Search matches any part of the name, so "kumar" finds "Ravi Kumar", and the start of the
email or phone. A match in the middle of a name cannot use an index, so MySQL reads every student. With 10,000
students a search took about 19 ms, which is fine here. For a much bigger list I would use a full-text index.

## Not included

- Payments cannot be edited or deleted. A real centre would need a refund or correction step.
- The React app has no automated tests. I tested it by hand in the browser.
