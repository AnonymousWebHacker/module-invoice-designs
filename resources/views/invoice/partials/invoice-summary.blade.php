@php
    $hasBillingAddress = trim(strip_tags($billing_address ?? '')) !== '';
    $hasShippingAddress = trim(strip_tags($shipping_address ?? '')) !== '';
@endphp

<div class="invoice-summary">
    <table role="presentation">
        <tbody>
            <tr>
                @if ($headerContent !== 'company' && trim(strip_tags($company_address ?? '')) !== '')
                    <td class="company-address">{!! $company_address !!}</td>
                @endif
                @if ($hasBillingAddress)
                    <td class="billing-address">
                        <b>@lang('pdf_bill_to')</b><br>
                        {!! $billing_address !!}
                    </td>
                @endif
                @if ($hasShippingAddress)
                    <td class="shipping-address">
                        <b>@lang('pdf_ship_to')</b><br>
                        {!! $shipping_address !!}
                    </td>
                @endif
                <td class="invoice-summary-metadata">
                    <table role="presentation">
                        @include('invoice-designs::invoice.partials.invoice-summary-details')
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</div>
