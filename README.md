# BulkLite Web

This legacy repository contains two runtimes: a Laravel 10 PHP application and
a separate Node.js WhatsApp service. The PHP dependencies are defined in
`composer.json`; the Node service starts from `app.js` using the root
`package.json`. They share environment settings in `.env.example` but have
separate dependency installation and test commands.

## Requirements

- PHP 8.1 or newer with the extensions required by Composer dependencies
- Composer
- Node.js and npm (the Node package declares Node.js 14.5 or newer; use a
  currently supported Node.js LTS release)
- A database configured for the Laravel application

## Local setup

Create a private environment file and set database, mail, storage, payment and
WhatsApp service values for the services you intend to run. Keep real values out
of Git.

```sh
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

In a second terminal, install and start the Node service:

```sh
npm ci
npm start
```

## Checks and limits

`php artisan test` runs the checked-in Laravel example tests. `node --check app.js`
checks the Node entry point's syntax; there is no Node test suite in the
repository. This checkout has no CI workflow or documented deployment
qualification. The Laravel and Node dependencies are old and should be audited
and updated before exposing either service to untrusted traffic.

No license file is present, so this README does not grant reuse rights.
