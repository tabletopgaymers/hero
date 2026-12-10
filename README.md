# Hero Project Summary

The "Hero" project is a web application developed by Tabletop Gaymers, a non-profit organization, to encourage the involvement of volunteers by gamifying the experience. Volunteers register as "heroes" who then complete tasks for the organization called "quests." As they complete the quests, they earn experience points (XP), gain levels, titles, and have special opportunities to earn physical rewards like t-shirts, buttons, ribbons, and enamel pins.

## System Requirements

The application is written using the Laravel 11 framework and requires:
- PHP 8.3
- MariaDB 11.4
- NodeJS 18.20
- Composer
- Artisan
- npm

The Laravel framework is configured to use:
- Tailwind CSS framework
- Breeze authentication kit
- TinyMCE rich text editor

The production application is managed using Laravel Forge and hosted on Azure servers running:
- Ubuntu
- Nginx
- MariaDB

## Development Environment

The application is developed on Windows machines running:
- Laravel Homestead through Vagrant on Oracle VirtualBox, configured to match the production environment
- PhpStorm by JetBrains (preferred IDE)
- DataGrip and other related tools

## Key Challenges

### Email Verification and Redirects
- Implemented handling for email verification links opened in different browsers.
- Configured middleware for unauthenticated email verification (`UnauthenticatedVerifyEmail`).
- Ensured proper redirects post-email verification to the login page.

### Middleware Configuration
- Added custom middleware (`LevelUpNotificationMiddleware`, `UnauthenticatedVerifyEmail`) in `bootstrap/app.php`.
- Defined middleware aliases for simplified use in routing.

### Routing and Middleware in Laravel 11
- Utilized the new method for middleware registration in Laravel 11.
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

### Symbolic Links and File Access in Homestead
- Addressed issues with symbolic links and explored `rsync` as a solution.
- Managed file access and synchronization in Homestead.

### Promotional Content for Hero Program
- Drafted and refined promotional flyer content for the Hero program.

### General Development Practices
- Used PhpStorm and GitHub for development and version control.
- Managed commits, handled errors, and utilized environment variables effectively.

## Project Setup Instructions

For a local install, use PHP 8.3 or later, Composer, and Node.js with npm. The default database uses PDO SQLite for a quick onboarding check. Use PDO MySQL with a private local MariaDB database to exercise all manager tools.

Download and extract the checkout, or clone it:

```sh
git clone https://github.com/tabletopgaymers/hero.git
cd hero
```

From the checkout, run:

```sh
composer setup
```

Setup installs PHP dependencies, then creates a local `.env` from `.env.example` if needed and checks its syntax. It then discovers Laravel packages, installs JavaScript dependencies, builds the frontend, generates a missing application key, and runs migrations. The default SQLite file is `database/database.sqlite`. To use MariaDB, create an empty local database and set its connection in `.env` before running setup. Setup uses the configured database and keeps any existing application key and accounts. For an existing checkout, use `APP_ENV=local` and clear any existing Laravel configuration cache first.

To create the first administrator in the same run, copy `.env.example` to `.env` if needed, then uncomment and set `BOOTSTRAP_ADMIN_EMAIL` and `BOOTSTRAP_ADMIN_PASSWORD` before running `composer setup`. Keep both values in the ignored local environment file. Use single quotes around a password with spaces, a hash sign, or a dollar sign. If it contains a single quote, use double quotes and escape literal double quotes, backslashes, and dollar signs with a backslash. Setup skips administrator creation when either setting is empty or the email already belongs to a user.

Open the Herd site's URL, or run `php artisan serve` and visit http://localhost:8000. Set `APP_URL` in `.env` to match the URL you use.

## Contribution Guidelines

We welcome contributions! Please follow these steps to contribute:

1. Fork the repository.
2. Create a new branch (`git checkout -b feature-branch`).
3. Commit your changes (`git commit -m 'Add new feature'`).
4. Push to the branch (`git push origin feature-branch`).
5. Create a new Pull Request.