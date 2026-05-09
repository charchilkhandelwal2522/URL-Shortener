# URL Shortener Assignment

This is my submission for the URL Shortener assignment, built with Laravel 10.

The project covers:
- role-based access control across companies and users
- invitation and tenant-scoping rules
- authenticated URL shortener flows
- feature tests for assignment-level behavior

## Stack

- PHP 8.1+
- Laravel 10
- SQLite (default for local setup) or MySQL

## Local Setup

1. Install dependencies:
   - `composer install`
2. Create env file:
   - `copy .env.example .env` (Windows)
3. Generate key:
   - `php artisan key:generate`
4. Configure DB in `.env`
   - SQLite or MySQL can be used
5. Run migrations + seeders:
   - `php artisan migrate --seed`
6. Start server:
   - `php artisan serve`

App runs on: [http://127.0.0.1:8000](http://127.0.0.1:8000)

## Default Login

The `DatabaseSeeder` calls `SuperAdminSeeder` (raw SQL insert) and creates:

- Email: `superadmin@example.com`
- Password: `password`

### Tester Note

For assignment/demo testing, user passwords are intentionally set to `password` (dummy credential).

## Rules Implemented

### Roles

- `super_admin`
- `admin`
- `member`

### Authentication

- standard Laravel session login/logout

### Invitation Rules

- Super Admin can invite Admin in a new company flow
- Admin can invite Admin and Member in their own company

### URL Rules

- Super Admin cannot create short URLs from the assignment flow
- Admin can view URLs and also created in their own company
- Member can created URLs and view URLs by themselves
- URL hits are tracked and shown in panel listings/downloads

## Running Tests

```bash
php artisan test
```

Current feature coverage includes:
- creation restrictions for Admin/Member/Super Admin
- admin visibility filtering
- member visibility filtering
- authenticated-only resolve behavior with redirect

## AI Usage

I used Cursor in a very limited way, mostly for minor UI cleanup and quick formatting suggestions.

Most of the implementation, business logic, debugging, and testing work was done by me manually.
