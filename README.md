# Hero Project Summary

The "Hero" project is a web application developed by Tabletop Gaymers, a non-profit organization, to encourage the involvement of volunteers by gamifying the experience. Volunteers register as "heroes" who then complete tasks for the organization called "quests." As they complete the quests, they earn experience points (XP), gain levels, titles, and have special opportunities to earn physical rewards like t-shirts, buttons, ribbons, and enamel pins.

## System Requirements

Hero uses Laravel 13. For local setup, install the command-line tools and PHP extensions before running the setup command.

- PHP 8.3 or later, within the range supported by `composer.lock`. The current lock supports PHP 8.3 through 8.5.
- Composer 2.
- Node.js with npm. Node.js 22 is recommended.
- PDO SQLite (`pdo_sqlite`) for the default local database, or PDO MySQL (`pdo_mysql`) for MariaDB.

The production application is managed using Laravel Forge and hosted on Azure servers running:
- Ubuntu
- Nginx
- MariaDB

## Development Environment

The team uses Laravel Herd on Windows. You can also run the application with Artisan's development server.

## Key Challenges

### Email Verification and Redirects
- Implemented handling for email verification links opened in different browsers.
- Configured middleware for unauthenticated email verification (`UnauthenticatedVerifyEmail`).
- Ensured proper redirects post-email verification to the login page.

### Middleware Configuration
- Added custom middleware (`LevelUpNotificationMiddleware`, `UnauthenticatedVerifyEmail`) in `bootstrap/app.php`.
- Defined middleware aliases for simplified use in routing.

### Routing and Middleware
- Register custom middleware in `bootstrap/app.php`.
- Implemented `Route::resource` for RESTful routing with implicit route naming.

### CSS and Tailwind
- Managed list styles with consistent margins and responsive visibility.
- Utilized `overflow-hidden` and other Tailwind classes for layout and design.

### File Management and Uploads
- Created a utility function to sanitize filenames using PHP regex.
- Ensured file path management compatibility across local and production environments.

### Node.js Versions
- Standardized Node.js versions across development and production using `nvm`.
- Addressed discrepancies in Node.js versions on different environments.

### TinyMCE Configuration
- Configured TinyMCE for spellcheck and autoresize.
- Customized content styles and editor behavior.

### Promotional Content for Hero Program
- Drafted and refined promotional flyer content for the Hero program.

### General Development Practices
- Used PhpStorm and GitHub for development and version control.
- Managed commits, handled errors, and utilized environment variables effectively.

## Project Setup Instructions

Download and extract the checkout, or make a local checkout with Git.

```sh
git clone https://github.com/tabletopgaymers/hero.git
cd hero
```

From the checkout, run this one setup command.

```sh
composer setup
```

Setup installs locked PHP and JavaScript dependencies, prepares a local `.env` if needed, builds the frontend, generates a missing application key, and runs migrations. With an empty users table, setup then provisions the default roles and grants and makes the Hero Registration quest available. Existing recognized registration quests remain usable with their original logs. When users already exist, setup skips default provisioning and preserves the existing accounts and application key.

The default SQLite file is `database/database.sqlite`. To use MariaDB, create a private local database and set its connection in `.env` before running setup. Use `APP_ENV=local` and clear any existing Laravel configuration cache before setup. Hosted releases use their own deployment process and dataset policy. Ordinary migrations apply schema changes.

To create the first administrator in the same run, copy `.env.example` to `.env` if needed, then uncomment and set `BOOTSTRAP_ADMIN_EMAIL` and `BOOTSTRAP_ADMIN_PASSWORD` before running `composer setup`. Keep both values in the ignored local environment file. Use single quotes around a password with spaces, a hash sign, or a dollar sign. If it contains a single quote, use double quotes and escape literal double quotes, backslashes, and dollar signs with a backslash. Setup skips administrator creation when either setting is empty or the email already belongs to a user. Creating a new administrator requires an empty users table.

Open the Herd site's URL, or run `php artisan serve` and visit http://localhost:8000. Set `APP_URL` in `.env` to match the URL you use.

### Rerun setup

Run `composer setup` again from the same checkout with the same local `.env` and database. It rebuilds assets, applies pending migrations, and retains the application key and existing accounts. It reuses existing default records on an empty-users rerun and skips default provisioning when accounts exist. A configured email that already exists is skipped. On a populated database, a different bootstrap email fails the administrator step and creates no account.

### Pre-merge verification

Use an approved disposable local database and synthetic values.

1. Verify the database target and start with an empty schema. Run `composer setup` with both optional bootstrap settings active. Confirm the expected roles and grants, one Hero Registration quest, and one verified synthetic administrator who can sign in.
2. Rerun `composer setup` with the same settings. Verify that the original app key and administrator still work and that there are no duplicate users, roles, grants, categories, or registration quests.
3. Change the bootstrap email to a different synthetic address and rerun against the same database. Confirm that the command reports the populated-database refusal and that the account list is unchanged. Restore the synthetic configuration after the check.

## Contribution Guidelines

We welcome contributions! Please follow these steps to contribute:

1. Fork the repository.
2. Create a new branch (`git checkout -b feature-branch`).
3. Commit your changes (`git commit -m 'Add new feature'`).
4. Push to the branch (`git push origin feature-branch`).
5. Create a new Pull Request.
