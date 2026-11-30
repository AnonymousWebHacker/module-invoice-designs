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

        $path = module_path($this->name);
        $this->loadViewsFrom($path.'/resources/views', 'invoice-designs');
        $this->loadRoutesFrom($path.'/routes/api.php');
        Registry::registerScript('invoice-designs', $path.'/dist/init.js');
        Registry::registerStyle('invoice-designs', $path.'/dist/init.css');
        Registry::registerDriver(PdfTemplateSource::DRIVER_TYPE, 'invoice-designs', ['class' => InvoiceTemplateSource::class]);
    }
}
