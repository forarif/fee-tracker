# Fee Tracker

[![CI](https://github.com/forarif/fee-tracker/actions/workflows/ci.yml/badge.svg)](https://github.com/forarif/fee-tracker/actions/workflows/ci.yml)

A small app for a coaching centre to track student fees. Staff record payments, see what is pending, and get an AI
draft for a polite fee reminder in English or Hindi.

**Stack:** Laravel 13, PHP 8.3, MySQL 8, React 19, Vite, Claude API. Built with Claude Code.

![Demo: dashboard, search, a payment, cancelling it, and a Hindi reminder](docs/screenshots/demo.gif)

## Why this project

When a coaching centre tracks fees in a notebook or a spreadsheet, two people can record the same payment, and it is hard
to say what is still pending. Fee Tracker keeps one correct balance for each student.

It is a portfolio project. It shows how I handle money, security, background jobs, AI and testing in a small Laravel and
React app.

## Features

- **Students:** add, edit, search and pagination, with the balance of each student.
- **Payments:** never more than the pending balance, never saved twice, and a receipt email from a queued job.
- **Cancel a payment:** admin only, with a reason. The payment stays in the list and an audit log keeps who and when.
- **Dashboard:** totals, collection of the last 12 months, and a CSV file of pending fees.
- **AI fee reminder:** Claude writes a draft, staff edit and approve it. The app never sends it.

## Try it with Docker

You need Docker with Compose.

```sh
git clone https://github.com/forarif/fee-tracker.git
cd fee-tracker
docker compose up --build
```

Open http://localhost:5180 when all containers run. These demo users are fake and only for local use:

| Role | Email | Password |
|---|---|---|
| Admin | admin@example.com | password |
| Staff | staff@example.com | password |

No API key is needed: reminders then use a fixed text, marked as a sample. For real drafts, put
`ANTHROPIC_API_KEY=your-key` in a file named `.env` in the main folder, which Git ignores. `docker compose down -v`
removes the demo and its data.

## Architecture

```mermaid
flowchart TB
    browser["React app"] -->|"JSON, session cookie"| api["Laravel API<br/>controllers, policies, form requests"]
    api --> services["Services<br/>money rules, transactions, row locks"]
    services --> db[("MySQL<br/>data, sessions, job queue")]
    db -->|jobs| worker["Queue worker"]
    worker -->|receipt| mail["Email (log file)"]
    worker -->|"first name and language only"| claude["Claude API"]
```

The API is described in [docs/openapi.yaml](docs/openapi.yaml)
([read it as a web page](https://redocly.github.io/redoc/?url=https://raw.githubusercontent.com/forarif/fee-tracker/main/docs/openapi.yaml)).
A test fails if a route or a response field is missing there.

## Key decisions

**Row lock on payments.** Two people can record a payment for one student at the same moment. Both would see the same
balance and pass the check. So [PaymentService](backend/app/Services/PaymentService.php) locks the student row first,
and the second request waits for the new balance. Changing the fee, cancelling a payment and deleting a student use the
same lock. [ConcurrentPaymentTest](backend/tests/Feature/ConcurrentPaymentTest.php) proves it with two real PHP
processes. Remove the lock and the test fails.

**One ID per payment.** If the answer to a request is lost, staff press "Save" again. The React app sends the same
`request_id`, so the API returns the saved payment and does not record a second one.

**Whole paise, no decimals.** ₹1,500.50 is stored as `150050`, so there are no rounding errors.

**The balance is not stored.** It is always calculated from the payments that are not cancelled, so it cannot go out of
sync.

**Payments are never edited or deleted.** A wrong payment is cancelled and recorded again. The history stays complete.

**Session cookie, not a token in the browser.** JavaScript cannot read the cookie, so an injected script cannot steal
it. CSRF protection is on and login is rate limited.

### AI fee reminder

- **The AI never decides a number.** It gets no amount. It must write `{amount}` once, and the app puts in the real
  balance. A text with any digit, number word, currency sign or link is rejected.
- **Little data leaves the app.** Claude gets the first name and the language. No email, phone or amount.
- **A person decides.** Staff read, edit and approve the text, then copy it. If the balance has changed, they must ask
  for a new draft.
- **Problems are planned for.** The call runs in a queued job with a timeout, up to 3 tries and clear messages. Each user
  has a daily limit, and each draft stores its tokens and cost.
- **Easy to replace and test.** The job depends on the
  [ReminderWriter](backend/app/Contracts/ReminderWriter.php) interface. Tests use a fake and never call the real API.

## Trade-offs

- **Search** finds any part of a name, so MySQL reads every student. This suits a small centre. A much bigger list would
  need a full-text index.
- **The queue** uses MySQL, so there is no Redis to run. A busy app would need a faster queue.
- **Receipts:** if the server stops in the moment between saving a payment and queuing the email, that receipt is lost.
  The payment is safe.
- **The number word check** is strict. It can reject a good text, and then the job tries again.
- **Drafts are polled** every 1.5 seconds while the worker writes. WebSockets would be too much for this.
- **Not included:** user management, password reset, refunds and sending reminders.

## Screenshots

All names, emails and phone numbers are fake.

| Dashboard | Students |
|---|---|
| ![Dashboard with totals and a monthly chart](docs/screenshots/dashboard.png) | ![Student list with search and balances](docs/screenshots/students.png) |

| Student, cancelled payment and Hindi reminder | On a phone |
|---|---|
| ![Student page with a cancelled payment and an approved reminder](docs/screenshots/student.png) | <img src="docs/screenshots/phone.png" alt="Student page on a phone" width="260"> |

## Setup without Docker

You need PHP 8.3 or newer, Composer, Node 20.19+ or 22.12+, and MySQL 8. The second database is only for tests.

```sh
mysql -u root -p -e "CREATE DATABASE fee_tracker; CREATE DATABASE fee_tracker_test;"

cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed

cd ../frontend
npm ci
```

If your MySQL user is not `root` with an empty password, change `DB_USERNAME` and `DB_PASSWORD` in `backend/.env` before
`migrate`. An API key for real reminders goes in the same file.

Then use three terminals and open http://localhost:5180:

| Folder | Command | What it does |
|---|---|---|
| `backend` | `php artisan serve` | API on port 8010 |
| `backend` | `php artisan queue:work` | Receipts and reminder drafts |
| `frontend` | `npm run dev` | React app on port 5180 |

Emails are written to `backend/storage/logs/laravel.log`. With Docker, use `docker compose logs worker`.

## Tests and checks

GitHub Actions runs all of these on every push. It also starts the Docker demo, logs in and asks for a reminder.

| Folder | Command | What it checks |
|---|---|---|
| `backend` | `php artisan test` | API, money rules, roles, AI rules |
| `backend` | `vendor/bin/phpstan analyse --memory-limit=1G` | Types, with Larastan at level 8 |
| `backend` | `vendor/bin/pint --test` | Code style |
| `frontend` | `npm test` | Login, student list, payment form, AI draft |
| `frontend` | `npm run lint` | ESLint with React and accessibility rules |

The backend tests need MySQL, not SQLite, because the app depends on MySQL row locks. They use only the
`fee_tracker_test` database.

## Author

**Mohammad Arif**, Senior Full-Stack Engineer (Laravel, React, MySQL)

[Portfolio](https://forarif.github.io/) | [LinkedIn](https://www.linkedin.com/in/tech-arif) |
[GitHub](https://github.com/forarif)
