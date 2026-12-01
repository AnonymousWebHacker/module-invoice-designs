@unless ($headerContent === 'invoice')
    <tr>
        <td class="attribute-label">@lang($invoice->isCreditNote() ? 'pdf_credit_note_number' : 'pdf_invoice_number')</td>
        <td class="attribute-value"> &nbsp;{{ $invoice->invoice_number }}</td>
    </tr>
    <tr>
        <td class="attribute-label">@lang($invoice->isCreditNote() ? 'pdf_credit_note_date' : 'pdf_invoice_date')</td>
        <td class="attribute-value"> &nbsp;{{ $invoice->formattedInvoiceDate }}</td>
    </tr>
@endunless
@unless ($invoice->isCreditNote())
    <tr>
        <td class="attribute-label">@lang('pdf_invoice_due_date')</td>
        <td class="attribute-value"> &nbsp;{{ $invoice->formattedDueDate }}</td>
    </tr>
@endunless
@include('app.pdf.partials.document-custom-fields', ['document' => $invoice])
