# Invoice Designs for InvoiceShelf

Invoice Designs is a visual invoice PDF editor for global administrators. Open it from **Administration → Modules → Invoice Designs → Open Invoice Designs** or **Global Settings → Invoice Designs**.

![Invoice Designs cover showing the Meridian, Linen, and Ledger invoice PDFs](resources/images/cover.png)

The gallery includes the three original InvoiceShelf templates and three additional styles. Copy a preset to change its header background, text color, and logo size and alignment. The sample PDF updates as you edit. Save designs to the invoice template picker, retire them when needed, or set one as the installation-wide default. While the module is active, existing invoices keep their assigned revision when you edit or retire a design.

[Meridian preview](resources/images/meridian-preview.png) · [Linen preview](resources/images/linen-preview.png) · [Ledger preview](resources/images/ledger-preview.png)

## Manual installation on InvoiceShelf 3.0.0-alpha.17

Apply the [InvoiceShelf 3.x integration patch](integration/invoiceshelf-3.x.patch) before installing this module. It lets the host discover contributed templates, list locally installed modules, and open their pages in Administration. This module ships the editor, API routes, migrations, preview images, and PDF views.

Use a test environment with a copy of your database for the first trial. If you run InvoiceShelf in Docker, apply the patch to the source and rebuild your custom image so the changes survive container recreation.

Copy this repository to `Modules/InvoiceDesigns` in the InvoiceShelf source tree. Run these commands from the host directory.

```bash
git apply --check Modules/InvoiceDesigns/integration/invoiceshelf-3.x.patch
git apply Modules/InvoiceDesigns/integration/invoiceshelf-3.x.patch
pnpm install --frozen-lockfile
pnpm build
php artisan optimize:clear
php artisan install:module InvoiceDesigns 0.1.0
```

The folder name is `InvoiceDesigns` and the module slug is `invoice-designs`. The module ships its compiled frontend in `dist/`.

1. Go to **Administration → Modules → Installed** and open **Invoice Designs**.
2. Copy a preset, change its header color, and save it.
3. Select the design on a test invoice and download the PDF. Edit the design and check that the invoice still uses its original revision.

When the module is disabled, its templates disappear from the picker and invoices that reference them use the host's fallback layout. Keep module data during uninstall if you intend to reuse those revisions.

## Development and publishing

See [CONTRIBUTING.md](CONTRIBUTING.md) for build and test instructions. You can try the module locally without Marketplace credentials.

Marketplace publication requires a recognized signing key and authorized credentials. The SDK workflow builds a reproducible ZIP, signs the release manifest, and submits it to the Marketplace service. After testing the module on your server, ask the InvoiceShelf maintainers about registering it and proposing the host integration upstream.

- [InvoiceShelf module SDK](https://github.com/InvoiceShelf/modules)
- [Signed release workflow](https://github.com/InvoiceShelf/modules/blob/3.5.0/.github/workflows/module-release.yml)
- [InvoiceShelf Marketplace](https://invoiceshelf.com/marketplace)

The module is licensed under AGPL-3.0-only. PDF.js is distributed under its [Apache 2.0 license](dist/PDFJS-LICENSE.txt).
