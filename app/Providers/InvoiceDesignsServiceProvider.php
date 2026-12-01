<?php

namespace Modules\InvoiceDesigns\Providers;

use App\Platform\Pdf\Rendering\PdfTemplateSource;
use InvoiceShelf\Modules\Registry;
use InvoiceShelf\Modules\Support\ModuleServiceProvider;
use Modules\InvoiceDesigns\Support\InvoiceTemplateSource;

final class InvoiceDesignsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'InvoiceDesigns';

    protected string $nameLower = 'invoicedesigns';

    public function boot(): void
    {
        parent::boot();

        if (! interface_exists(PdfTemplateSource::class)) {
            return;
        }

        $translator = $this->app['translator'];

        // Laravel does not retry flat JSON keys in its fallback locale.
        $translator->handleMissingKeysUsing(static function (string $key, array $replace, string $locale, bool $fallback) use ($translator): ?string {
            if (! $fallback || ! str_starts_with($key, 'pdf_')) {
                return null;
            }

            $language = str_replace('_', '-', $locale);
            $base = explode('-', $language, 2)[0];

            foreach (array_unique([$language, $base, $translator->getFallback(), 'en']) as $candidate) {
                if (! $candidate || $candidate === $locale) {
                    continue;
                }

                $label = $translator->get($key, [], $candidate, false);
                if (is_string($label) && $label !== $key) {
                    return $label;
                }
            }

            return null;
        });

        $path = module_path($this->name);
        $this->loadViewsFrom($path.'/resources/views', 'invoice-designs');
        $this->loadRoutesFrom($path.'/routes/api.php');
        Registry::registerScript('invoice-designs', $path.'/dist/init.js');
        Registry::registerStyle('invoice-designs', $path.'/dist/init.css');
        Registry::registerDriver(PdfTemplateSource::DRIVER_TYPE, 'invoice-designs', ['class' => InvoiceTemplateSource::class]);
    }
}
