# ICS checkout

The storefront, council dashboard and payment page use the existing maroon/red, gold and dark palette. Shared refinements live in `public/css/ics-ui.css`; Tailwind utilities are built locally with Vite instead of the browser CDN.

## Local preview

```sh
php artisan migrate
npm run build
php artisan serve
```

Open `http://127.0.0.1:8000`, sign in using an existing campus account, add an item and choose a payment method. Cash reserves the item as unpaid. GCash/Maya reference numbers or uploaded receipts stay pending until a council officer verifies them. Card orders require a confirmed payment session.

**Demo Pay** completes the demo flow without a charge. It is enabled by `PAYMENT_SANDBOX_ENABLED=true` on the hosted demo and by default in local development. A live PayMongo secret disables the simulator. Both simulated and PayMongo test-mode payments are recorded as **Test Payment**.

## PayMongo

Set the PayMongo test secret as `PAYMONGO_SECRET_KEY` in the Render environment for the hosted demo or in `.env` for local development. The PayMongo dashboard's Test Mode switch does not configure the store. Live collections require live merchant credentials, enabled payment methods and a publicly reachable HTTPS application URL. Keep credentials out of Git. Redeploy after changing Render variables or run `php artisan config:clear` for local changes.

Wallet/card details are entered on the provider checkout page. A success redirect is not proof of payment: the server checks the provider's paid transaction, PHP currency and exact amount. Payment sessions persist in the database and can fund one matching reservation. Retry submissions return that reservation without deducting stock again.

The reservation fee is PHP 10 per order. Prices, available quantities and size stock are checked on the server. Stock updates and reservations commit together. If stock runs out after an online payment, the student receives an error and must contact the council with the payment reference; refunding requires the merchant's provider account.

## Phone QR links

Use a normal phone camera to open the checkout link. A local computer and phone need the same network and a LAN-accessible XAMPP server. The default `php artisan serve` loopback preview can be opened only on the computer; use the **Open payment portal** button there. Do not scan the portal link inside the GCash app as a merchant payment QR.

## Checks

```sh
php artisan test
node tests/frontend/checkout.cjs
npm run build
```

Feature tests use an isolated in-memory SQLite database and mocked provider responses. They render test-only storefront, council and payment HTML in `scratch/verified-*.html`; the JavaScript check parses those pages and verifies that cross-window messages cannot declare a payment paid. No real transaction is made by these checks.

The new migration adds `payment_sessions` without replacing existing merchandise, students or reservations. In-flight legacy file-based demo sessions must be restarted after upgrading.
