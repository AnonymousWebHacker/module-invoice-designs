<?php

namespace Modules\InvoiceDesigns\Http\Controllers;

use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use App\Platform\Operations\Models\Setting;
use App\Platform\Pdf\Rendering\PdfService;
use App\Platform\Pdf\Rendering\PdfTemplateUtils;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;
use Modules\InvoiceDesigns\Support\Designs;

class InvoiceDesignController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'templates' => PdfTemplateUtils::getFormattedTemplates('invoice'),
            'revisions' => Designs::invoiceDesigns(),
            'bases' => Designs::INVOICE_DESIGN_BASES,
            'default' => Setting::getSetting(Designs::INVOICE_DESIGN_DEFAULT),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $source = $request->validate(['source' => ['nullable', 'string', 'max:43']])['source'] ?? null;
        $family = $source === null ? null : Designs::invoiceDesign($source)['family'] ?? null;

        abort_if($source !== null && $family === null, 404);

        $design = $this->invoiceDesign($request);
        $revision = DB::transaction(function () use ($design, $family): array {
            if ($family !== null) {
                Designs::lockActiveInvoiceDesignFamily($family);
            }

            return Designs::publishInvoiceDesign($design, $family);
        });

        return response()->json($revision, 201);
    }

    public function setDefault(Request $request): JsonResponse
    {
        $name = $request->validate(['name' => ['present', 'nullable', 'string', 'max:255']])['name'];
        $available = array_column(PdfTemplateUtils::getFormattedTemplates('invoice', ''), 'name');
        $request->validate(['name' => ['nullable', Rule::in($available)]]);

        $family = Designs::invoiceDesign($name)['family'] ?? null;
        $default = $family ?? $name;
        DB::transaction(function () use ($family, $default): void {
            if ($family !== null) {
                Designs::lockActiveInvoiceDesignFamily($family);
            }

            Setting::setSetting(Designs::INVOICE_DESIGN_DEFAULT, $default);
        });

        return response()->json(['default' => $default]);
    }

    public function destroy(string $name): Response
    {
        $revision = Designs::invoiceDesign($name);
        abort_if($revision === null, 404);

        Designs::archiveInvoiceDesignFamily($revision['family']);

        return response()->noContent();
    }

    public function preview(Request $request): Response
    {
        if ($request->has('template')) {
            $available = array_column(PdfTemplateUtils::getFormattedTemplates('invoice', ''), 'name');
            $name = $request->validate(['template' => ['required', 'string', Rule::in($available)]])['template'];
            $resolved = PdfTemplateUtils::resolveTemplate('invoice', $name, 'invoice1');
            $design = $resolved['data']['invoiceDesign'] ?? null;
            $view = $resolved['view'];
        } else {
            $design = $this->invoiceDesign($request);
            $view = Designs::builtInInvoiceView($design);
        }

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

        $shared = [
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
        $previous = array_intersect_key(View::getShared(), $shared);
        View::share($shared);

        try {
            if ($design !== null && $request->input('format') === 'thumbnail') {
                return response(view($view)->render(), 200, ['Cache-Control' => 'no-store']);
            }

            $pdf = PdfService::loadView($view)->output();
        } finally {
            View::share($previous + array_fill_keys(array_keys($shared), null));
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function invoiceDesign(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'base' => ['required', Rule::in(array_keys(Designs::INVOICE_DESIGN_BASES))],
            'header_background' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'header_text' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'logo_alignment' => ['required', Rule::in(['left', 'center', 'right'])],
            'logo_height' => ['required', 'integer', 'between:24,100'],
        ]);
    }
}
