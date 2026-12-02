# BulkLite Web

This legacy repository contains two runtimes: a Laravel 10 PHP application and
a separate Node.js WhatsApp service. The PHP dependencies are defined in
`composer.json`; the Node service starts from `app.js` using the root
`package.json`. They share environment settings in `.env.example` but have
separate dependency installation and test commands.

## Requirements

- PHP 8.1 or newer with the extensions required by Composer dependencies
- Composer
- Node.js 18 or newer and npm; use a currently supported Node.js LTS release
  such as Node.js 22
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

## WhatsApp service authentication

Generate a unique server credential before starting either runtime:

```sh
node -e "console.log(require('node:crypto').randomBytes(32).toString('hex'))"
```

Store that value as `WA_SERVER_API_KEY` in the private environment file shared by
PHP and Node. Never put the value in a URL, frontend bundle or Git. Restart the
Node process and run `php artisan config:clear` (or rebuild the deployment's
configuration cache) after changing it. Laravel's WhatsApp client sends the key
in `X-WA-API-Key`; external service clients must send that header too. Requests
without a matching key return 401; an unconfigured service returns 503. This is
an intentional security change for previously unauthenticated clients.
The same key also authenticates Node callbacks to Laravel
(`/api/set-device-status/*` and `/api/send-webhook/*`); update and restart both
runtimes together. Callback requests do not follow redirects.

The four `/cron/*` maintenance endpoints also require `X-WA-API-Key`.
Update existing scheduled HTTP jobs to include this private header; unauthenticated
jobs now fail with 401 instead of executing. Keep the key out of job URLs and logs.

The Node listener defaults to `127.0.0.1`. Keep it on a private interface; if
remote access is required, set `WA_SERVER_HOST` explicitly and use TLS and a
firewall. A shared service key does not provide per-user authorization; user
access must continue through the authenticated Laravel application.

## Checks and limits

`npm test` runs Node authentication and HTTP boundary tests.
`php artisan test --filter='WhatsApp|RouteSafety|BulkMessageAuthorization'`
runs the focused PHP authentication, route safety and ownership regressions;
`php artisan test` also includes the original Laravel example tests.
The security regression workflow runs the focused Node and PHP checks on pushes
and pull requests. It does not exercise real WhatsApp accounts or payment providers.
This checkout has no documented deployment qualification. The WhatsApp runtime
in `whatsapp.js` is inherited obfuscated code and includes a third-party license
verification request capable of modifying the environment file. The new service
key is attached only to the two first-party callbacks, never to that third-party
request. That legacy behavior requires a separate source/provenance review.
The legacy WhatsApp dependency chain still has unresolved security advisories;
a successful authentication check does not qualify live messaging or payment flows.

No license file is present, so this README does not grant reuse rights.
