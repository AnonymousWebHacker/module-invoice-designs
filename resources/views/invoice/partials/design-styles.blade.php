@if (! empty($invoiceDesign))
    <style>
        .header-container {
            background-color: {{ $invoiceDesign['header_background'] ?? $invoiceDesign['accent'] ?? '#FFFFFF' }};
        }
        .header-container .header-section-right,
        .header-container .company-address,
        .header-container h1,
        .header-container h2,
        .header-container h3,
        .header-container h4 {
            color: {{ $invoiceDesign['header_text'] ?? ($invoiceDesign['base'] === 'invoice2' ? '#FFFFFF' : '#111827') }};
        }
        .invoice-logo-cell {
            text-align: {{ $invoiceDesign['logo_alignment'] }};
        }
        .custom-header-table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }
        .custom-header-title { font-size: 16px; line-height: 1.2; }
        .custom-header-table td {
            vertical-align: middle;
            overflow-wrap: break-word;
        }
        .custom-header-table .company-address,
        .custom-header-table .company-address * {
            color: {{ $invoiceDesign['header_text'] ?? ($invoiceDesign['base'] === 'invoice2' ? '#FFFFFF' : '#111827') }} !important;
        }
        .header-container[data-header-content] .custom-header-table td + td {
            padding-left: 16px;
        }
        @if (in_array($invoiceDesign['base'], ['invoice1', 'invoice3'], true))
            .invoice-summary { padding: 24px 30px 0; }
            .invoice-summary table { width: 100%; border-collapse: collapse; table-layout: fixed; }
            .invoice-summary > table > tbody > tr > td {
                width: auto;
                padding: 0 12px 0 0;
                vertical-align: top;
                overflow-wrap: break-word;
            }
            .invoice-summary > table > tbody > tr > .invoice-summary-metadata { padding-right: 0; }
            .invoice-summary h3 { margin-top: 0; }
            .invoice-summary .attribute-label { width: 48%; padding-right: 6px; }
            .invoice-summary .attribute-value { white-space: normal; overflow-wrap: break-word; }
        @endif
        @if ($invoiceDesign['base'] === 'invoice3')
            .header-container .company-address * {
                color: {{ $invoiceDesign['header_text'] ?? '#111827' }};
            }
            .header-container[data-header-content] .custom-header-table {
                min-height: 50px;
            }
        @elseif ($invoiceDesign['base'] === 'invoice2')
            .header-container {
                height: auto;
                min-height: 141px;
            }
            .invoice-logo-cell {
                display: table-cell;
                width: 60%;
                padding: 16px 0 16px 30px;
            }
            [data-header-content="logo"] .invoice-logo-cell {
                width: 100%;
                padding-right: 30px;
            }
            .header-company-details * {
                color: {{ $invoiceDesign['header_text'] ?? '#FFFFFF' }} !important;
            }
            .invoice-logo-cell .header-logo {
                position: static;
                padding: 0;
                max-width: 100%;
            }
            .header-section-right.invoice-details-container {
                display: table-cell;
                float: none;
                vertical-align: middle;
            }
        @elseif ($invoiceDesign['base'] === 'invoice1')
            .header-container {
                height: auto;
                min-height: 90px;
                margin-bottom: 0;
            }
            .header-container[data-header-content] .custom-header-table {
                height: 90px;
            }
            .header-container[data-header-content] .custom-header-table td {
                padding: 12px 30px;
            }
            .header-bottom-divider {
                position: static;
            }
            .invoice-logo-cell { padding: 0 30px; }
            .invoice-logo-cell .header-logo {
                margin: 12px 0;
                padding: 0;
            }
        @endif
        @if ($invoiceDesign['apply_text_color_to_sections'] ?? false)
            body .items-table .item-table-heading {
                color: {{ \Modules\InvoiceDesigns\Support\DesignColors::sectionText($invoiceDesign, 'items') }} !important;
            }
            body .total-display-table .total-border-left,
            body .total-display-table .total-border-right {
                color: {{ \Modules\InvoiceDesigns\Support\DesignColors::sectionText($invoiceDesign, 'total') }} !important;
            }
        @endif
    </style>
@endif
