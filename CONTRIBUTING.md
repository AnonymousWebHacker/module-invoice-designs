# Contributing to Invoice Designs

Use PHP 8.4, Composer, Node 24, and pnpm 11.

```bash
composer install
composer run lint
composer run test
vendor/bin/invoiceshelf-module validate-package .
pnpm install --frozen-lockfile
pnpm run lint
pnpm exec tsc --noEmit
pnpm run build
```

Write commit messages in English. Include the rebuilt files in `dist/` with frontend changes. The host loads those files directly.

To run the integration tests, install the module in a local InvoiceShelf checkout with the supplied patch applied. Copy `integration/HostInvoiceDesignTest.php` to `tests/Feature/Pdf/ModuleInvoiceDesignTest.php` in that checkout and run `php artisan test --compact tests/Feature/Pdf/ModuleInvoiceDesignTest.php` there.

When Marketplace registration is authorized, publish an unprefixed tag that matches the version in `module.json`, such as `0.1.1`. The initial release channel is `insider`.
