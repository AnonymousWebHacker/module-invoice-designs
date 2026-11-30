<?php

namespace Modules\InvoiceDesigns\Support;

use App\Domains\Sales\Models\Invoice;

final class InvoiceDesignPreview
{
    public static function thumbnail(string $view, array $design): string
    {
        $html = view($view, self::data($design))->render();

        return preg_replace(
            '/<head>/i',
            '<head><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; style-src \'unsafe-inline\'; img-src data:; font-src data:">',
            $html,
            1,
        ) ?? $html;
    }

    public static function data(?array $design): array
    {
        $invoice = new class extends Invoice
        {
            public function getFormattedInvoiceDateAttribute($value): string
            {
                return '2026-11-01';
            }

            public function getFormattedDueDateAttribute($value): string
            {
                return '2026-11-30';
            }
        };
        $invoice->forceFill([
            'invoice_number' => 'INV-0001',
            'type' => Invoice::TYPE_INVOICE,
            'discount_per_item' => 'NO',
            'tax_per_item' => 'NO',
            'tax_included' => false,
            'invoice_date' => '2026-11-01',
            'due_date' => '2026-11-30',
            'sub_total' => 15000,
            'discount' => 0,
            'tax' => 2700,
            'total' => 17700,
            'due_amount' => 17700,
        ]);
        $invoice->setRelation('customer', (object) [
            'name' => 'Example Customer',
            'company' => (object) ['name' => 'Example Studio'],
            'currency' => (object) [
                'precision' => 2,
                'decimal_separator' => '.',
                'thousand_separator' => ',',
                'symbol' => '$',
                'swap_currency_symbol' => false,
            ],
        ]);
        $invoice->setRelation('items', collect([
            (object) ['name' => 'Design', 'description' => 'Brand identity', 'quantity' => 2, 'unit_name' => null, 'price' => 5000, 'total' => 10000],
            (object) ['name' => 'Consulting', 'description' => 'Project review', 'quantity' => 1, 'unit_name' => null, 'price' => 5000, 'total' => 5000],
        ]));
        $invoice->setRelation('taxes', collect([
            (object) ['calculation_type' => 'percentage', 'name' => 'VAT', 'percent' => 18, 'amount' => 2700],
        ]));

        return [
            'invoice' => $invoice,
            'invoiceDesign' => $design,
            'customFields' => collect(),
            'documentFields' => collect(),
            'company_address' => '<h3>Example Studio</h3>12 Market Street',
            'billing_address' => '<h3>Example Customer</h3>34 Main Street',
            'shipping_address' => '<br />',
            'notes' => 'Thank you for your business.',
            'logo' => resource_path('static/img/logo.png'),
            'taxes' => collect(),
            'payment_link' => null,
        ];
    }
}
