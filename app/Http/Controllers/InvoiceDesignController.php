<?php

namespace Modules\InvoiceDesigns\Http\Controllers;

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
use Modules\InvoiceDesigns\Support\DesignColors;
use Modules\InvoiceDesigns\Support\Designs;
use Modules\InvoiceDesigns\Support\InvoiceDesignPreview;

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

        if ($design !== null && $request->input('format') === 'thumbnail') {
            return response(InvoiceDesignPreview::thumbnail($view, $design), 200, ['Cache-Control' => 'no-store']);
        }

        $shared = InvoiceDesignPreview::data($design);
        $previous = array_intersect_key(View::getShared(), $shared);
        View::share($shared);

        try {
            $pdf = PdfService::loadView($view)->output();
        } finally {
            View::share($previous + array_fill_keys(array_keys($shared), null));
        }

        $colors = $design === null ? null : DesignColors::resolve($design, $shared['logo']);

        return response($pdf, 200, [
            'X-Invoice-Logo-Color' => $colors['detected'] ?? '',
            'X-Invoice-Low-Contrast' => ($colors['low_contrast'] ?? false) ? '1' : '0',
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function invoiceDesign(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'base' => ['required', Rule::in(array_keys(Designs::INVOICE_DESIGN_BASES))],
            'header_content' => ['sometimes', 'required', Rule::in(['preset', 'logo', 'invoice', 'company'])],
            'header_background' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'header_text' => ['required', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'use_logo_color' => ['sometimes', 'boolean'],
            'apply_text_color_to_sections' => ['sometimes', 'boolean'],
            'logo_alignment' => ['required', Rule::in(['left', 'center', 'right'])],
            'logo_height' => ['required', 'integer', 'between:24,100'],
        ]);
    }
}
