<?php

namespace Modules\InvoiceDesigns\Support;

use App\Platform\Operations\Models\Setting;
use App\Platform\Pdf\Rendering\ImageUtils;
use App\Platform\Pdf\Rendering\PdfTemplateSource;

final class InvoiceTemplateSource implements PdfTemplateSource
{
    public function templates(string $type, string $imageFormat): array
    {
        if ($type !== 'invoice') {
            return [];
        }

        $templates = [];
        foreach (Designs::INVOICE_DESIGN_BASES as $name => $preset) {
            if (! isset($preset['label'])) {
                continue;
            }

            $templates[] = [
                'name' => $name,
                'label' => $preset['label'],
                'path' => $this->image($name, $imageFormat),
                'custom' => false,
            ];
        }

        $listedFamilies = [];
        foreach (Designs::invoiceDesigns() as $revision) {
            $family = $revision['family'];
            if (isset($listedFamilies[$family])) {
                continue;
            }

            $listedFamilies[$family] = true;
            $template = [
                'name' => $revision['name'],
                'label' => $revision['design']['title'],
                'path' => '',
                'custom' => true,
            ];

            if ($imageFormat === 'base64') {
                $design = $revision['design'];
                $template['thumbnail'] = rescue(
                    fn () => InvoiceDesignPreview::thumbnail(Designs::builtInInvoiceView($design), $design),
                );
            }

            $templates[] = $template;
        }

        return $templates;
    }

    public function resolve(string $type, string $name): ?array
    {
        if ($type !== 'invoice') {
            return null;
        }

        $design = Designs::invoiceDesign($name)['design'] ?? null;

        if ($design !== null) {
            return ['view' => Designs::builtInInvoiceView($design), 'data' => ['invoiceDesign' => $design]];
        }

        return isset(Designs::INVOICE_DESIGN_BASES[$name]['label'])
            ? ['view' => Designs::builtInInvoiceView(['base' => $name]), 'data' => []]
            : null;
    }

    public function preferred(string $type): ?string
    {
        if ($type !== 'invoice') {
            return null;
        }

        $default = Setting::getSetting(Designs::INVOICE_DESIGN_DEFAULT);
        if (is_string($default) && str_starts_with($default, 'design-')) {
            foreach (Designs::invoiceDesigns() as $revision) {
                if ($default === $revision['family']) {
                    return $revision['name'];
                }
            }
        }

        return $default;
    }

    private function image(string $name, string $format): string
    {
        $path = dirname(__DIR__, 2).'/resources/images/'.$name.'.png';

        return match ($format) {
            '' => '',
            'path' => $path,
            default => ImageUtils::toBase64Src($path),
        };
    }
}
