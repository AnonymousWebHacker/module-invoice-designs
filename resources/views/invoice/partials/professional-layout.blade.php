@php
    if (isset($invoiceDesign) && (($invoiceDesign['use_logo_color'] ?? false) || ($invoiceDesign['apply_text_color_to_sections'] ?? false))) {
        $invoiceDesign['header_text'] = \Modules\InvoiceDesigns\Support\DesignColors::resolve($invoiceDesign, $logo ?? null)['text'];
    }
@endphp
@php
    $style = \Modules\InvoiceDesigns\Support\Designs::INVOICE_DESIGN_BASES[$preset];
    $background = $invoiceDesign['header_background'] ?? $style['header_background'];
    $headerText = $invoiceDesign['header_text'] ?? $style['header_text'];
    $alignment = $invoiceDesign['logo_alignment'] ?? $style['logo_alignment'];
    $headerContent = $invoiceDesign['header_content'] ?? 'preset';
    $showCompanyAddress = $headerContent !== 'company' && trim(strip_tags($company_address ?? '')) !== '';
    $showBillingAddress = trim(strip_tags($billing_address ?? '')) !== '';
    $showShippingAddress = trim(strip_tags($shipping_address ?? '')) !== '';
    $ledgerRule = strtolower($background) === $style['header_background'] ? '#27745d'
        : \Modules\InvoiceDesigns\Support\DesignColors::readableText($headerText, $background);
    $inlineDetails = $headerContent === 'company' && ($showBillingAddress || $showShippingAddress);
    $creditNote = $invoice->isCreditNote();
    $documentLabel = $creditNote ? 'pdf_credit_note_label' : 'pdf_invoice_label';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>@lang($documentLabel) - {{ $invoice->invoice_number }}</title>
    @include('app.pdf.partials.fonts')
    @include('invoice-designs::invoice.partials.design-styles')
    <style>
        body { margin: 36px 42px; color: #222b30; font-size: 12px; line-height: 1.45; }
        h1, h2, h3, p { margin: 0; }
        h1 { font-size: 34px; line-height: 1.15; }
        .masthead { background-color: {{ $background }}; color: {{ $headerText }}; padding: 21px 23px; }
        .masthead[data-header-content] .custom-header-table { height: {{ (int) ($invoiceDesign['logo_height'] ?? 50) + ($preset === 'linen' ? 38 : 28) }}px; }
        .masthead[data-header-content] .custom-header-table td + td { padding-left: 16px; }
        .brand { text-align: {{ $alignment }}; margin-bottom: 15px; font-size: 18px; font-weight: bold; }
        .brand img { vertical-align: middle; max-width: 100%; }
        .identity { width: 100%; border-collapse: collapse; color: {{ $headerText }}; }
        .identity td { vertical-align: bottom; }
        .masthead .custom-header-title { font-size: 22px; }
        .masthead .custom-header-detail { font-size: 13px; }
        .masthead .company-address h3 { font-size: 15px; }
        .ledger .masthead .custom-header-title { font-size: 20px; }
        .linen .masthead .custom-header-title { font-weight: normal; }
        .number { text-align: right; font-size: 13px; word-wrap: break-word; }
        .details, .addresses { width: 100%; border-collapse: collapse; margin-top: 22px; table-layout: fixed; }
        .details td { padding: 4px 0; border-bottom: 1px solid #e4e8e9; word-wrap: break-word; }
        .attribute-label { width: 45%; font-weight: bold; }
        .attribute-value { text-align: right; }
        .addresses > tbody > tr > td { vertical-align: top; padding: 0 12px 0 0; word-wrap: break-word; }
        .addresses > tbody > tr > td:last-child { padding-right: 0; }
        .address-label, .notes-label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; margin-bottom: 5px; }
        .addresses .address-details { width: 48%; }
        .address-details .details { margin-top: 0; }
        .addresses h3 { font-size: 13px; }
        .items-table { margin-top: 26px; border-collapse: collapse; }
        .item-table-heading { padding: 8px 6px; font-size: 10px; text-transform: uppercase; }
        .item-cell { padding: 8px 6px; border-bottom: 1px solid #e4e8e9; word-wrap: break-word; }
        .item-description { color: #4d575e; font-size: 10px; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .item-cell-table-hr { display: none; }
        .total-display-table { width: 48%; margin: 14px 0 0 auto; page-break-inside: avoid; }
        .total-display-table td { padding: 3px 8px; }
        .total-table-attribute-value { text-align: right; font-weight: bold; }
        .total-border-left, .total-border-right { font-size: 14px; padding: 8px !important; font-weight: bold; }
        .total-display-table .border-0 { border: 0; }
        .notes { margin-top: 24px; max-width: 100%; word-wrap: break-word; }

        .meridian .masthead { border-bottom: 5px solid #64b5b2; }
        .meridian .item-table-heading { background-color: #eaf2f5; color: #17334a; }
        .meridian .total-border-left, .meridian .total-border-right { background-color: #17334a; color: #fff !important; }

        .linen .masthead { border-top: 1px solid #806048; border-bottom: 3px double #806048; }
        .linen h1 { font-family: "DejaVu Serif", Georgia, serif; font-weight: normal; }
        .linen .identity td { display: block; text-align: center; }
        .linen .number { padding-top: 5px; }
        .linen .item-table-heading { color: #594333; border-bottom: 2px solid #a8876b; }
        .linen .total-border-left, .linen .total-border-right { background-color: #f4ede2; color: #382b24 !important; }

        .ledger .masthead { border-left: 5px solid {{ $ledgerRule }}; border-bottom: 1px solid #bdd4ca; }
        .ledger h1 { font-size: 29px; text-transform: uppercase; letter-spacing: 2px; }
        .ledger .addresses { background-color: #eef6f2; }
        .ledger .addresses > tbody > tr > td { padding: 12px; }
        .ledger .item-table-heading { background-color: #25473e; color: #fff; }
        .ledger .total-border-left, .ledger .total-border-right { border-top: 2px solid #27745d; color: #183d34 !important; }
    </style>
</head>
<body class="{{ $preset }}">
    @if ($headerContent !== 'preset')
        @include('invoice-designs::invoice.partials.custom-header', ['headerClass' => 'masthead'])
    @else
        <header class="masthead">
            <div class="brand">
                @if ($logo)
                    <img style="height:{{ \Modules\InvoiceDesigns\Support\Designs::fittedLogoHeight($logo, (int) ($invoiceDesign['logo_height'] ?? 50), 620) }}px;" src="{{ \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($logo) }}" alt="">
                @else
                    {{ $invoice->customer->company?->name }}
                @endif
            </div>
            <table class="identity" role="presentation">
                <tr>
                    <td><h1>@lang($documentLabel)</h1></td>
                    <td class="number">{{ $invoice->invoice_number }}</td>
                </tr>
            </table>
        </header>
    @endif

    @include('app.pdf.partials.credit-note-banner')

    @if ($showCompanyAddress || $showBillingAddress || $showShippingAddress)
        <table class="addresses" role="presentation">
            <tbody>
            <tr>
                @if ($showCompanyAddress)
                    <td>{!! $company_address !!}</td>
                @endif
                @if ($showBillingAddress)
                    <td><div class="address-label">@lang('pdf_bill_to')</div>{!! $billing_address !!}</td>
                @endif
                @if ($showShippingAddress)
                    <td><div class="address-label">@lang('pdf_ship_to')</div>{!! $shipping_address !!}</td>
                @endif
                @if ($inlineDetails)
                    <td class="address-details">
                        <table class="details" role="presentation">
                            @include('invoice-designs::invoice.partials.invoice-summary-details')
                        </table>
                    </td>
                @endif
            </tr>
            </tbody>
        </table>
    @endif

    @unless ($inlineDetails)
    <table class="details" role="presentation">
        @if (in_array($headerContent, ['logo', 'company'], true))
            <tr>
                <td class="attribute-label">@lang($creditNote ? 'pdf_credit_note_number' : 'pdf_invoice_number')</td>
                <td class="attribute-value">{{ $invoice->invoice_number }}</td>
            </tr>
        @endif
        @unless ($headerContent === 'invoice')
            <tr>
                <td class="attribute-label">@lang($creditNote ? 'pdf_credit_note_date' : 'pdf_invoice_date')</td>
                <td class="attribute-value">{{ $invoice->formattedInvoiceDate }}</td>
            </tr>
        @endunless
        @unless ($creditNote)
            <tr>
                <td class="attribute-label">@lang('pdf_invoice_due_date')</td>
                <td class="attribute-value">{{ $invoice->formattedDueDate }}</td>
            </tr>
        @endunless
        @include('app.pdf.partials.document-custom-fields', ['document' => $invoice])
    </table>

    @endunless

    @include('app.pdf.invoice.partials.table')

    <div class="notes">
        @if ($notes)
            <div class="notes-label">@lang('pdf_notes')</div>
            {!! $notes !!}
        @endif
        @include('app.pdf.partials.payment-link')
    </div>
</body>
</html>
