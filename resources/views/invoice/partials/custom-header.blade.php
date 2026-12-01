<div class="{{ $headerClass ?? 'header-container' }}" data-header-content="{{ $headerContent }}" style="background-color: {{ $invoiceDesign['header_background'] }}; color: {{ $invoiceDesign['header_text'] }}; page-break-inside: avoid;">
    <table role="presentation" class="custom-header-table">
        <tr>
            <td style="text-align: {{ $invoiceDesign['logo_alignment'] }}; {{ $headerContent !== 'logo' ? 'width: 60%;' : '' }}">
                @if ($logo)
                    <img style="height: {{ \Modules\InvoiceDesigns\Support\Designs::fittedLogoHeight($logo, (int) $invoiceDesign['logo_height'], $headerContent === 'logo' ? 620 : 355) }}px; max-width: 100%; vertical-align: middle;" src="{{ \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($logo) }}" alt="Company Logo">
                @elseif ($headerContent !== 'company' || trim(strip_tags($company_address ?? '')) === '')
                    <strong>{{ $invoice->customer->company?->name }}</strong>
                @endif
            </td>
            @if ($headerContent === 'invoice')
                <td style="text-align: right; vertical-align: middle; word-wrap: break-word;">
                    <h1 class="custom-header-title" style="margin: 0;">@lang($invoice->isCreditNote() ? 'pdf_credit_note_label' : 'pdf_invoice_label')</h1>
                    <div class="custom-header-detail">{{ $invoice->invoice_number }}</div>
                    <div class="custom-header-detail">{{ $invoice->formattedInvoiceDate }}</div>
                </td>
            @elseif ($headerContent === 'company')
                <td class="company-address" style="text-align: right; color: {{ $invoiceDesign['header_text'] }}; word-wrap: break-word;">{!! $company_address !!}</td>
            @endif
        </tr>
    </table>
</div>
