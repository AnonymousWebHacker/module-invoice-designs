<?php

namespace Modules\InvoiceDesigns\Support;

final class DesignColors
{
    public static function resolve(array $design, ?string $logo): array
    {
        $detected = ($design['use_logo_color'] ?? false) ? self::dominant($logo) : null;
        $text = $detected ?? $design['header_text'] ?? '#000000';

        return [
            'text' => $text,
            'detected' => $detected,
            'low_contrast' => self::contrast($text, $design['header_background'] ?? '#ffffff') < 4.5
                || (($design['apply_text_color_to_sections'] ?? false) && (self::contrast($text, self::sectionBackground($design, 'items')) < 4.5
                    || self::contrast($text, self::sectionBackground($design, 'total')) < 4.5)),
        ];
    }

    public static function sectionText(array $design, string $section): string
    {
        return self::readableText($design['header_text'], self::sectionBackground($design, $section));
    }

    public static function readableText(string $text, string $background): string
    {
        if (self::contrast($text, $background) >= 4.5) {
            return $text;
        }

        return self::contrast('#000000', $background) > self::contrast('#ffffff', $background)
            ? '#000000'
            : '#ffffff';
    }

    private static function sectionBackground(array $design, string $section): string
    {
        return match ([$design['base'], $section]) {
            ['ledger', 'items'] => '#25473e',
            ['meridian', 'items'] => '#eaf2f5',
            ['meridian', 'total'] => '#17334a',
            ['linen', 'total'] => '#f4ede2',
            default => '#ffffff',
        };
    }

    private static function dominant(?string $path): ?string
    {
        if (! $path || ! is_file($path) || ! function_exists('imagecreatefromstring') || filesize($path) > 10_000_000) {
            return null;
        }

        $size = @getimagesize($path);
        if (! $size || $size[0] * $size[1] > 12_000_000) {
            return null;
        }

        $contents = @file_get_contents($path);
        $image = $contents === false ? false : @imagecreatefromstring($contents);
        if (! $image) {
            return null;
        }

        $width = min(96, $size[0]);
        $height = min(96, $size[1]);
        $buckets = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $pixel = imagecolorat($image, (int) (($x + 0.5) * $size[0] / $width), (int) (($y + 0.5) * $size[1] / $height));
                ['red' => $r, 'green' => $g, 'blue' => $b, 'alpha' => $alpha] = imagecolorsforindex($image, $pixel);
                $weight = 127 - $alpha;
                if ($weight === 0) {
                    continue;
                }

                // Group nearby shades so antialiasing and compression do not split the dominant color.
                $key = (($r >> 4) << 8) | (($g >> 4) << 4) | ($b >> 4);
                [$count, $red, $green, $blue] = $buckets[$key] ?? [0, 0, 0, 0];
                $buckets[$key] = [$count + $weight, $red + $r * $weight, $green + $g * $weight, $blue + $b * $weight];
            }
        }

        if ($buckets === []) {
            return null;
        }

        uasort($buckets, fn (array $a, array $b): int => $b[0] <=> $a[0]);
        [$weight, $red, $green, $blue] = reset($buckets);

        return sprintf('#%02x%02x%02x', round($red / $weight), round($green / $weight), round($blue / $weight));
    }

    private static function contrast(string $first, string $second): float
    {
        $luminance = static function (string $color): float {
            $channels = array_map(static function (string $channel): float {
                $value = hexdec($channel) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(substr($color, 1), 2));

            return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
        };
        $a = $luminance($first);
        $b = $luminance($second);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }
}
