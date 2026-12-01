<?php

namespace Modules\InvoiceDesigns\Support;

use App\Platform\Operations\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Designs
{
    public const INVOICE_DESIGN_BASES = [
        'invoice1' => ['header_background' => '#ffffff', 'header_text' => '#111827', 'logo_alignment' => 'center'],
        'invoice2' => ['header_background' => '#7675ff', 'header_text' => '#ffffff', 'logo_alignment' => 'left'],
        'invoice3' => ['header_background' => '#ffffff', 'header_text' => '#111827', 'logo_alignment' => 'left'],
        'meridian' => ['label' => 'Meridian', 'header_background' => '#17334a', 'header_text' => '#ffffff', 'logo_alignment' => 'left'],
        'linen' => ['label' => 'Linen', 'header_background' => '#f4ede2', 'header_text' => '#382b24', 'logo_alignment' => 'center'],
        'ledger' => ['label' => 'Ledger', 'header_background' => '#ffffff', 'header_text' => '#183d34', 'logo_alignment' => 'right'],
    ];

    public const INVOICE_DESIGN_DEFAULT = 'default_invoice_design';

    public static function invoiceDesigns(): array
    {
        return DB::table('invoice_design_revisions')
            ->whereNotIn('family', DB::table('invoice_design_revisions')->whereNotNull('archived_at')->select('name'))
            ->orderByDesc('id')->get()
            ->map(fn (object $row): array => self::decodeInvoiceDesign($row))
            ->all();
    }

    public static function invoiceDesign(?string $name): ?array
    {
        if (! Str::startsWith($name ?? '', 'design-')) {
            return null;
        }

        $row = DB::table('invoice_design_revisions')->where('name', $name)->first();

        return $row ? self::decodeInvoiceDesign($row) : null;
    }

    public static function lockActiveInvoiceDesignFamily(string $family): void
    {
        $root = DB::table('invoice_design_revisions')->where('name', $family)->lockForUpdate()->first();
        abort_if(! $root || $root->archived_at !== null, 404);
    }

    public static function archiveInvoiceDesignFamily(string $family): void
    {
        DB::transaction(function () use ($family): void {
            self::lockActiveInvoiceDesignFamily($family);

            DB::table('invoice_design_revisions')->where('name', $family)->update(['archived_at' => now()]);

            if (Setting::getSetting(self::INVOICE_DESIGN_DEFAULT) === $family) {
                Setting::setSetting(self::INVOICE_DESIGN_DEFAULT, null);
            }
        });
    }

    public static function publishInvoiceDesign(array $design, ?string $family = null): array
    {
        $name = 'design-'.Str::uuid();
        $family ??= $name;

        $id = DB::table('invoice_design_revisions')->insertGetId([
            'name' => $name,
            'family' => $family,
            'design' => json_encode($design, JSON_THROW_ON_ERROR),
        ]);

        return ['name' => $name, 'family' => $family, 'revision' => $id, 'design' => $design];
    }

    private static function decodeInvoiceDesign(object $row): array
    {
        return [
            'name' => $row->name,
            'family' => $row->family,
            'revision' => (int) $row->id,
            'design' => json_decode($row->design, true, 512, JSON_THROW_ON_ERROR),
        ];
    }

    public static function fittedLogoHeight(string $logo, int $height, int $maxWidth): int
    {
        $size = @getimagesize($logo);

        return $size && $size[0] > 0
            ? max(1, min($height, (int) floor($maxWidth * $size[1] / $size[0])))
            : $height;
    }

    public static function builtInInvoiceView(array $design): string
    {
        return 'invoice-designs::invoice.'.$design['base'];
    }
}
