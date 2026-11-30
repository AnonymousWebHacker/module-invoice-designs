<?php

namespace Modules\InvoiceDesigns\Lifecycle;

use App\Platform\Operations\Models\Setting;
use InvoiceShelf\Modules\Contracts\DataCleanup as DataCleanupContract;
use Modules\InvoiceDesigns\Support\Designs;

final class DataCleanup implements DataCleanupContract
{
    public function cleanup(): void
    {
        Setting::setSetting(Designs::INVOICE_DESIGN_DEFAULT, null);
    }
}
