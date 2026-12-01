<?php

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Laravel\Sanctum\Sanctum;
use Modules\InvoiceDesigns\Providers\InvoiceDesignsServiceProvider;
use Modules\InvoiceDesigns\Support\DesignColors;
use Modules\InvoiceDesigns\Support\Designs;
use Modules\InvoiceDesigns\Support\InvoiceDesignPreview;

beforeEach(function (): void {
    $module = base_path('Modules/InvoiceDesigns');
    foreach (glob($module.'/database/migrations/*.php') as $file) {
        (require $file)->up();
    }
    $this->app->register(InvoiceDesignsServiceProvider::class);
    $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
    $this->designUser = User::findOrFail(1);
    $this->designCompany = $this->designUser->companies()->firstOrFail();
    Sanctum::actingAs($this->designUser);

    $this->designPath = '/api/v1/super-admin/invoice-designs';
    $this->designPayload = [
        'title' => 'Studio invoice',
        'base' => 'invoice1',
        'header_background' => '#123456',
        'header_text' => '#ffffff',
        'logo_alignment' => 'left',
        'logo_height' => 72,
    ];
});

test('a newly published revision becomes the global default without changing existing invoices', function () {
    $this->getJson($this->designPath)->assertOk()->assertJsonPath('templates.0.name', 'invoice1');

    $first = $this->postJson($this->designPath, $this->designPayload)->assertCreated()->json();
    $this->putJson($this->designPath.'/default', ['name' => $first['name']])->assertOk();

    $invoice = Invoice::factory()->hasItems(1)->create([
        'company_id' => $this->designCompany->id,
        'template_name' => $first['name'],
    ]);

    $second = $this->postJson($this->designPath, [
        ...$this->designPayload,
        'source' => $first['name'],
        'header_background' => '#654321',
    ])->assertCreated()->assertJsonPath('family', $first['family'])->json();

    $this->withHeader('company', $this->designCompany->id)
        ->getJson('/api/v1/invoices/templates')
        ->assertOk()
        ->assertJsonPath('invoiceTemplates.0.name', $second['name'])
        ->assertJsonPath('invoiceTemplates.0.label', $this->designPayload['title'])
        ->assertJsonMissing(['name' => $first['name']]);

    $html = $this->get("/invoices/pdf/{$invoice->unique_hash}?preview")->assertOk()->getContent();
    expect($html)->toContain('#123456', 'text-align: left')->not->toContain('#654321');
    expect($this->get("/invoices/pdf/{$invoice->unique_hash}")->assertOk()->getContent())
        ->toStartWith('%PDF-');

    $invoice->update(['template_name' => $second['name']]);
    $html = $this->get("/invoices/pdf/{$invoice->unique_hash}?preview")->assertOk()->getContent();
    expect($html)->toContain('#654321')->not->toContain('#123456');
});

test('saved design thumbnails use sample data and the saved revision styles in the gallery and picker', function () {
    $design = $this->postJson($this->designPath, $this->designPayload)->assertCreated()->json();

    $gallery = $this->getJson($this->designPath)->assertOk()->json('templates');
    $picker = $this->withHeader('company', $this->designCompany->id)
        ->getJson('/api/v1/invoices/templates')->assertOk()->json('invoiceTemplates');

    foreach ([$gallery, $picker] as $templates) {
        $byName = array_column($templates, null, 'name');
        expect($byName[$design['name']]['thumbnail'])
            ->toContain('Content-Security-Policy', 'Purvi Panjvani', 'Web Design', 'Logo Design', '30.00', '#123456', 'height:72px');
        expect($byName['invoice1']['path'])->toStartWith('data:image/');
    }
});

test('logo color drives the PDF accents and falls back to the manual color', function () {
    if (! extension_loaded('gd')) {
        $this->markTestSkipped('GD is required for this logo fixture.');
    }

    $logo = tempnam(sys_get_temp_dir(), 'invoice-logo-');
    try {
        $image = imagecreatetruecolor(20, 1);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, 19, 0, imagecolorallocatealpha($image, 255, 255, 255, 127));
        imagefilledrectangle($image, 0, 0, 5, 0, imagecolorallocate($image, 0, 0, 200));
        imagefilledrectangle($image, 6, 0, 9, 0, imagecolorallocate($image, 200, 0, 0));
        imagepng($image, $logo);

        $design = [
            ...$this->designPayload,
            'header_background' => '#ffffff',
            'header_text' => '#ffffff',
            'use_logo_color' => true,
            'apply_text_color_to_sections' => true,
        ];
        expect(DesignColors::resolve($design, $logo))->toBe([
            'text' => '#0000c8', 'detected' => '#0000c8', 'low_contrast' => false,
        ]);
        expect(DesignColors::resolve($design, null))->toBe([
            'text' => '#ffffff', 'detected' => null, 'low_contrast' => true,
        ]);

        $saved = $this->postJson($this->designPath, $design)->assertCreated()
            ->assertJsonPath('design.use_logo_color', true)
            ->assertJsonPath('design.apply_text_color_to_sections', true)
            ->json('design');
        foreach (array_keys(Designs::INVOICE_DESIGN_BASES) as $base) {
            $data = InvoiceDesignPreview::data([...$saved, 'base' => $base]);
            $data['logo'] = $logo;
            $html = view(Designs::builtInInvoiceView($data['invoiceDesign']), $data)->render();
            expect($html)->toContain('color: #0000c8', 'color: #0000c8 !important', 'body .items-table .item-table-heading');
        }

        $this->postJson($this->designPath.'/preview', $saved)
            ->assertOk()
            ->assertHeader('X-Invoice-Logo-Color', DesignColors::resolve($saved, InvoiceDesignPreview::data($saved)['logo'])['detected']);
    } finally {
        unlink($logo);
    }
});

test('Ledger company headers keep the accent rule and table band with billing in the first column', function () {
    $design = [
        ...$this->designPayload,
        'base' => 'ledger',
        'header_content' => 'company',
        'header_background' => '#160b0b',
        'header_text' => '#b7baff',
        'apply_text_color_to_sections' => true,
        'logo_height' => 100,
    ];
    $data = InvoiceDesignPreview::data($design);
    $html = view(Designs::builtInInvoiceView($design), $data)->render();
    $document = new DOMDocument;
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $row = '//table[@class="addresses"]/tbody/tr';

    expect($xpath->evaluate("normalize-space($row/td[1])"))->toContain('Purvi Panjvani');
    expect($xpath->evaluate("normalize-space($row/td[2])"))->toContain('INV-100001');
    expect($html)->toContain('border-left: 5px solid #b7baff', 'background-color: #25473e')
        ->not->toContain('background-color: #fff !important');
    expect(DesignColors::sectionText($design, 'items'))->toBe('#b7baff');
    expect(DesignColors::sectionText($design, 'total'))->toBe('#000000');
    expect(Designs::fittedLogoHeight($data['logo'], 100, 355))->toBeLessThan(100);
});

test('deleting a design removes its full family from the picker and preserves existing invoices', function () {
    $first = $this->postJson($this->designPath, $this->designPayload)->assertCreated()->json();
    $latest = $this->postJson($this->designPath, [
        ...$this->designPayload,
        'source' => $first['name'],
    ])->assertCreated()->json();
    $this->putJson($this->designPath.'/default', ['name' => $latest['name']])->assertOk();

    $invoice = Invoice::factory()->hasItems(1)->create([
        'company_id' => $this->designCompany->id,
        'template_name' => $first['name'],
    ]);

    $this->deleteJson($this->designPath.'/invoice2')->assertNotFound();
    $this->deleteJson($this->designPath.'/'.$latest['name'])->assertNoContent();
    $this->getJson($this->designPath)->assertOk()
        ->assertJsonCount(0, 'revisions')
        ->assertJsonPath('default', null);
    $this->withHeader('company', $this->designCompany->id)
        ->getJson('/api/v1/invoices/templates')->assertOk()
        ->assertJsonMissing(['name' => $first['name']])
        ->assertJsonMissing(['name' => $latest['name']]);
    $this->postJson($this->designPath, [
        ...$this->designPayload,
        'source' => $first['name'],
    ])->assertNotFound();

    expect($this->get("/invoices/pdf/{$invoice->unique_hash}?preview")->assertOk()->getContent())
        ->toContain('#123456');
});

test('the editor previews each base as a PDF and rejects unsupported design values', function (string $base) {
    $this->withExceptionHandling();
    $preview = $this->postJson($this->designPath.'/preview', [...$this->designPayload, 'base' => $base])
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($preview->getContent())->toStartWith('%PDF-');

    $thumbnail = $this->postJson($this->designPath.'/preview', [
        ...$this->designPayload,
        'base' => $base,
        'format' => 'thumbnail',
    ])->assertOk()->getContent();
    $logo = InvoiceDesignPreview::data(null)['logo'];
    $maxWidth = match ($base) {
        'invoice2' => 400,
        'invoice3' => 335,
        default => 620,
    };
    $height = Designs::fittedLogoHeight($logo, $this->designPayload['logo_height'], $maxWidth);
    expect($thumbnail)->toContain('background-color: #123456', 'color: #ffffff', "height:{$height}px");

    $this->postJson($this->designPath, [...$this->designPayload, 'header_background' => 'red'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('header_background');
})->with(['invoice1', 'invoice2', 'invoice3', 'meridian', 'linen', 'ledger']);

test('invoice designs can only be managed by the global administrator', function () {
    Sanctum::actingAs(User::factory()->create(['role' => 'user']));

    $this->getJson($this->designPath)->assertForbidden();
    $this->deleteJson($this->designPath.'/invoice1')->assertForbidden();
    $this->postJson($this->designPath, $this->designPayload)->assertForbidden();
    $this->postJson($this->designPath.'/preview', $this->designPayload)->assertForbidden();
    $this->putJson($this->designPath.'/default', ['name' => 'invoice1'])->assertForbidden();
});

test('header content changes where details appear without dropping them', function (string $base) {
    foreach (['logo', 'invoice', 'company'] as $mode) {
        $revision = $this->postJson($this->designPath, [
            ...$this->designPayload,
            'base' => $base,
            'header_content' => $mode,
        ])->assertCreated()->assertJsonPath('design.header_content', $mode)->json();

        $html = $this->postJson($this->designPath.'/preview', [
            'template' => $revision['name'],
            'format' => 'thumbnail',
        ])->assertOk()->getContent();

        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $header = (new DOMXPath($document))->query("//*[@data-header-content='{$mode}']")->item(0);

        expect($header)->not->toBeNull();
        expect(str_contains($header->textContent, 'INV-100001'))->toBe($mode === 'invoice');
        expect(str_contains($header->textContent, 'F-8, Above TBZ'))->toBe($mode === 'company');
        expect($document->getElementsByTagName('body')->item(0)->textContent)
            ->toContain('INV-100001', 'F-8, Above TBZ');

        $pdf = $this->postJson($this->designPath.'/preview', ['template' => $revision['name']])
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        expect($pdf->getContent())->toStartWith('%PDF-');
    }
})->with(['invoice1', 'invoice2', 'invoice3', 'meridian', 'linen', 'ledger']);

test('invoice2 keeps its native invoice details typography when changing header content', function () {
    $render = function (string $mode): DOMXPath {
        $html = $this->postJson($this->designPath.'/preview', [
            ...$this->designPayload,
            'base' => 'invoice2',
            'header_content' => $mode,
            'format' => 'thumbnail',
        ])->assertOk()->getContent();

        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    };

    $preset = $render('preset');
    $invoice = $render('invoice');
    $invoiceDetails = "//td[@class='header-section-right invoice-details-container']";
    expect($invoice->query($invoiceDetails)->item(0)->C14N())
        ->toBe($preset->query($invoiceDetails)->item(0)->C14N());

    $company = $render('company');
    expect($company->query("//*[@data-header-content='company']//h3")->item(0)->textContent)
        ->toBe('Bytefury');
    expect($company->query("//div[@class='invoice-details-container body-invoice-details']/h4")->item(0)->textContent)
        ->toBe('INV-100001');
});

test('invoice preview falls back to readable JSON labels for regional and unsupported locales', function (string $locale, string $invoiceNumber, string $items) {
    app()->setLocale($locale);

    $this->postJson($this->designPath.'/preview', [...$this->designPayload, 'format' => 'thumbnail'])
        ->assertOk()
        ->assertSee($invoiceNumber)
        ->assertSee($items)
        ->assertDontSee('pdf_invoice_number')
        ->assertDontSee('pdf_items_label');
})->with([
    ['es_PE', 'Numero de factura', 'Artículos'],
    ['zz', 'Invoice Number', 'Items'],
]);
