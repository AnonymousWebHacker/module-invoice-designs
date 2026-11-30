<?php

use App\Platform\Pdf\Rendering\PdfTemplateSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! interface_exists(PdfTemplateSource::class)) {
            throw new RuntimeException('Invoice Designs requires the InvoiceShelf template-source integration. See the module README.');
        }

        Schema::create('invoice_design_revisions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 43)->unique();
            $table->string('family', 43)->index();
            $table->json('design');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_design_revisions');
    }
};
