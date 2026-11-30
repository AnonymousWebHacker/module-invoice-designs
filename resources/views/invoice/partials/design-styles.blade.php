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
        @if ($invoiceDesign['base'] === 'invoice2')
            .header-container {
                height: auto;
                min-height: 141px;
            }
            .invoice-logo-cell {
                display: table-cell;
                width: 60%;
                padding: 16px 0 16px 30px;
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
            .header-bottom-divider {
                position: static;
            }
            .invoice-logo-cell .header-logo {
                margin: 12px 0;
                padding: 0;
            }
        @endif
    </style>
@endif
