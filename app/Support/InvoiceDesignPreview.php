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
                return '01/01/2017';
            }

            public function getFormattedDueDateAttribute($value): string
            {
                return '01/01/2017';
            }

            public function getFormattedCustomFieldValueBySlug($slug)
            {
                return $slug === 'terms' ? 'Due on Receipt' : null;
            }
        };
        $invoice->forceFill([
            'invoice_number' => 'INV-100001',
            'type' => Invoice::TYPE_INVOICE,
            'discount_per_item' => 'YES',
            'tax_per_item' => 'NO',
            'tax_included' => false,
            'invoice_date' => '2017-01-01',
            'due_date' => '2017-01-01',
            'sub_total' => 2800,
            'discount' => 0,
            'tax' => 200,
            'total' => 3000,
            'due_amount' => 3000,
        ]);
        $invoice->setRelation('customer', (object) [
            'name' => 'Purvi Panjvani',
            'company' => (object) ['name' => 'Bytefury'],
            'currency' => (object) [
                'precision' => 2,
                'decimal_separator' => '.',
                'thousand_separator' => ',',
                'symbol' => '',
                'swap_currency_symbol' => false,
            ],
        ]);
        $description = 'As Cicero would put it, “Um, not so fast.” The placeholder text, beginning with the line “Lorem ipsum dolor sit amet, consectetur adipiscing elit”, looks like Latin because in its youth, centuries ago, it was Latin';
        $item = [
            'description' => $description,
            'quantity' => 12,
            'unit_name' => null,
            'price' => 1900,
            'discount_type' => 'percentage',
            'discount' => 2,
            'total' => 1900,
        ];
        $invoice->setRelation('items', collect([
            (object) (['name' => 'Web Design'] + $item),
            (object) (['name' => 'Logo Design'] + $item),
        ]));
        $invoice->setRelation('taxes', collect([
            (object) ['calculation_type' => 'fixed', 'name' => 'Tax', 'fixed_amount' => 200, 'amount' => 200],
        ]));

        return [
            'invoice' => $invoice,
            'invoiceDesign' => $design,
            'customFields' => collect(),
            'documentFields' => collect([(object) ['slug' => 'terms', 'label' => 'Terms']]),
            'company_address' => '<h3>Bytefury</h3>F-8, Above TBZ<br>Sahkari Hart, Krishna complex<br>Bhavnagar, Gujrat 364001<br>India<br>+91-08141901002<br>GSTIN: 24DDF7682FHVCS6',
            'billing_address' => '<h3>Purvi Panjvani</h3>7884 Bunnel Hill Road<br>Springboro<br>45066<br>U.S.A.',
            'shipping_address' => '',
            'notes' => '',
            'logo' => resource_path('static/img/logo.png'),
            'taxes' => collect(),
            'payment_link' => null,
        ];
    }
}
