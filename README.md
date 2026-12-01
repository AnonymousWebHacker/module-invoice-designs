# Invoice Designs for InvoiceShelf

<p align="center">
  <b>Upstream project</b><br>
  <a href="https://github.com/InvoiceShelf/InvoiceShelf/releases"><img src="https://img.shields.io/github/v/release/InvoiceShelf/InvoiceShelf" alt="Latest stable InvoiceShelf release"></a>
  <a href="https://github.com/InvoiceShelf/InvoiceShelf/stargazers"><img src="https://img.shields.io/github/stars/InvoiceShelf/InvoiceShelf" alt="InvoiceShelf GitHub stars"></a>
  <a href="https://github.com/InvoiceShelf/InvoiceShelf/issues"><img src="https://img.shields.io/github/issues/InvoiceShelf/InvoiceShelf" alt="Open InvoiceShelf issues"></a>
  <a href="https://github.com/InvoiceShelf/InvoiceShelf/blob/3.x/LICENSE"><img src="https://img.shields.io/github/license/InvoiceShelf/InvoiceShelf" alt="InvoiceShelf license"></a>
  <a href="https://github.com/InvoiceShelf/InvoiceShelf/commits/3.x/"><img src="https://img.shields.io/github/last-commit/InvoiceShelf/InvoiceShelf/3.x" alt="Latest commit on InvoiceShelf 3.x"></a>
</p>

Invoice Designs is a visual invoice PDF editor for global administrators. Open it from **Administration → Modules → Invoice Designs → Open Invoice Designs** or **Global Settings → Invoice Designs**.

![Invoice Designs cover showing the Meridian, Linen, and Ledger invoice PDFs](resources/images/cover.png)

The gallery includes the three original InvoiceShelf templates and three additional styles. Copy a preset to change its header background, text color, and logo size and alignment. The sample PDF updates as you edit, and saved designs show a thumbnail in both the gallery and the invoice template picker. Save designs to the invoice template picker, retire them when needed, or set one as the installation-wide default. The invoice template picker shows only the latest revision of each active design. While the module is active, existing invoices keep their assigned revision when you edit or retire a design. To apply an updated design to an existing invoice, open the invoice, choose the design again, and save the invoice.

Enable **Use the dominant logo color** to derive the header text color from the issuing company's logo. The editor and gallery use the sample logo. Color detection uses PHP GD for supported raster logos and ignores transparent pixels. On Ubuntu, use the GD package that matches the PHP runtime serving InvoiceShelf (for example, `php8.4-gd` with PHP 8.4-FPM). When GD is unavailable or the logo cannot be decoded, the design uses its manual header text color. Enable **Apply the text color to item headings and totals** to reuse the selected color on those rows. The editor shows the detected sample color and flags low contrast. Item headings and totals retain their preset backgrounds and use readable black or white text when the selected color has insufficient contrast.

This editor update ships compiled assets in `dist/`. Include that directory along with the PHP and Blade files when deploying the source update manually.


[Meridian preview](resources/images/meridian-preview.png) · [Linen preview](resources/images/linen-preview.png) · [Ledger preview](resources/images/ledger-preview.png)

## Install from GitHub Releases

Download [Invoice Designs 0.1.1](https://github.com/AnonymousWebHacker/module-invoice-designs/releases/download/Invoice_Designs_v0.1.1/invoice-designs-0.1.1.zip) from the release's **Assets** section. The ZIP contains the `InvoiceDesigns/` folder and its compiled frontend in `dist/`. You can upload it to your VPS through a file manager or download it directly there. Installing the packaged module requires no npm, pnpm, or frontend build on the VPS.

### Update an existing installation

If **Administration → Settings → Invoice Designs** already works with your current host integration, back up `Modules/InvoiceDesigns` outside the `Modules/` directory. Extract the ZIP into `Modules/` and replace the existing module files. Check that the resulting path is `Modules/InvoiceDesigns/module.json`. Keep the files accessible to the application user (`www-data` on a typical Nginx installation).

For the 0.1.0 to 0.1.1 update, replacing the files applies the new PDF templates while preserving saved designs in the database. Open the editor and generate a fresh preview. If Laravel still serves an old compiled view, clear the view cache as the application user with `php artisan view:clear`. The Installed page can still show 0.1.0 after a file-only update because InvoiceShelf stores the registered version in its database. To update that record, run the [registration commands below](#register-and-verify-the-module) for 0.1.1.

### Unreleased preview changes

The current source uses the original InvoiceShelf sample invoice across the editor, custom-design thumbnails, and the Meridian, Linen, and Ledger gallery images. Compare the layouts using Bytefury, Purvi Panjvani, invoice `INV-100001`, and the Web Design and Logo Design line items. When invoice details move into the header, the customized invoice1 and invoice3 layouts place the company and billing addresses side by side. Invoice1 also places billing and invoice details side by side when company details move into the header. Meridian, Linen, and Ledger use the same approach in their company header mode. Wide logos scale proportionally to fit their header column. Invoice3 also uses this arrangement in logo-only mode, and its header background extends to the divider in every header mode. The source falls back to readable PDF labels when the active locale is missing a translation. These changes apply to sample previews, and actual invoices continue to use their own data and saved design revisions.

To test these changes before the next release, deploy the updated module files from the same source revision into `Modules/InvoiceDesigns`, including `app/`, `resources/`, and the compiled `dist/` directory, following the backup steps above. Generate a fresh preview. On a host where the current integration is already deployed, this update requires no frontend build on the server or module migration.

### Troubleshoot custom thumbnails in the invoice picker

If a custom design appears by name in the invoice template picker but shows a document icon while the presets show images, check that the host is serving the frontend built with the current integration patch. The patched picker reads the custom thumbnail supplied by the module. Deploy the matching host `public/build/` from the patched build checkout and reload the invoice editor. See [Build the patched host](#build-the-patched-host).

### First-time installation on InvoiceShelf 3.0.0-alpha.17

A stock InvoiceShelf host needs the [InvoiceShelf 3.x integration patch](integration/invoiceshelf-3.x.patch) and the corresponding host frontend build. You can build the patched host on another machine and deploy its patched PHP files and compiled `public/build/` directory to the VPS. After extracting the module ZIP, a first-time installation still requires the one-time Artisan registration below to run the module migrations and enable it.

Use a test environment with a copy of your database for the first trial. If you run InvoiceShelf in Docker, apply the patch to the source and rebuild your custom image so the changes survive container recreation.

### Check PHP before running Artisan

On a native Ubuntu/Nginx installation, run the checks from the InvoiceShelf directory as the application user (`www-data` in this example).

```bash
sudo -u www-data -- php -v
sudo -u www-data -- php --ri zip
sudo -u www-data -- php --ri dom
sudo -u www-data -- php -r 'echo implode(", ", PDO::getAvailableDrivers()), PHP_EOL;'
```

| Check | Why it matters | Ubuntu package for PHP 8.5 |
| --- | --- | --- |
| `zip` | InvoiceShelf loads backup configuration that uses `ZipArchive` during Artisan startup. | `php8.5-zip` |
| `dom` | HTML and PDF rendering use `DOMDocument`. | `php8.5-xml` |
| PDO driver for the configured database | The module installer runs migrations. An SQLite connection needs `pdo_sqlite`. | `php8.5-sqlite3` for SQLite, `php8.5-mysql` for MySQL or MariaDB |

Install only the missing packages as root and match the package version to your PHP runtime. For example, if all three checks fail on a PHP 8.5 installation using SQLite, run `apt install php8.5-zip php8.5-xml php8.5-sqlite3`. Then repeat the checks. For Nginx, check which PHP-FPM service the site uses, enable the required extensions for that version as well, and reload that service after an extension change. Keep your existing InvoiceShelf database configuration.

### Build the patched host

The module ships its compiled frontend in `dist/`. The patch also changes InvoiceShelf's frontend, so build the **host** assets once from the patched source. Use the Node.js and pnpm versions declared in the host's `package.json`. You can build in a separate checkout of the same release and deploy the resulting `public/build/` together with the patched host PHP files and module directory. This lets a VPS installed from a release ZIP keep Node.js and pnpm off the server.

Copy the module to `Modules/InvoiceDesigns` in the InvoiceShelf source tree. The folder name is `InvoiceDesigns` and the module slug is `invoice-designs`. From the InvoiceShelf root in the build checkout, run these commands as the checkout owner.

```bash
git apply --check Modules/InvoiceDesigns/integration/invoiceshelf-3.x.patch
git apply Modules/InvoiceDesigns/integration/invoiceshelf-3.x.patch
pnpm install --frozen-lockfile
pnpm build
```

### Register and verify the module

Once the patched files, host build, and module directory are in place, run these commands from the deployed InvoiceShelf root. Substitute your application user for `www-data` if needed.

```bash
sudo -u www-data -- php artisan optimize:clear &&
sudo -u www-data -- php artisan install:module InvoiceDesigns 0.1.1
```

If Artisan fails because a PHP extension is missing, enable the extension and retry the Artisan commands using the existing build. A successful module install can return to the shell without printing a confirmation.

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
