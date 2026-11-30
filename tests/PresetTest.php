<?php

namespace Modules\InvoiceDesigns\Tests;

use Modules\InvoiceDesigns\Support\Designs;
use PHPUnit\Framework\TestCase;

final class PresetTest extends TestCase
{
    public function test_each_preset_has_a_view_and_each_added_style_has_a_thumbnail(): void
    {
        $module = dirname(__DIR__);

        self::assertCount(6, Designs::INVOICE_DESIGN_BASES);

        foreach (Designs::INVOICE_DESIGN_BASES as $name => $preset) {
            self::assertFileExists($module."/resources/views/invoice/{$name}.blade.php");
            self::assertMatchesRegularExpression('/^#[a-f0-9]{6}$/', $preset['header_background']);
            self::assertMatchesRegularExpression('/^#[a-f0-9]{6}$/', $preset['header_text']);
            if (isset($preset['label'])) {
                self::assertFileExists($module."/resources/images/{$name}.png");
            }
        }
    }
}
