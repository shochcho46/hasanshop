<?php

namespace Modules\Storefront\Support;

use Modules\Product\Models\Product;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Responsive image attributes from the media-library conversions (thumb 400w, card 800w, large 1600w).
 * Only conversions that have actually been generated go into srcset, so a missing queue worker never
 * produces broken candidates; the src falls back to the original file, then to the placeholder SVG.
 */
final class ProductMedia
{
    public const WIDTHS = ['thumb' => 400, 'card' => 800, 'large' => 1600];

    /**
     * @return array{src: string, srcset: ?string, placeholder: bool}
     */
    public static function main(Product $product, string $conversion = 'card'): array
    {
        $media = $product->getFirstMedia('main');

        return [
            'src' => $product->imageUrl($conversion),
            'srcset' => $media ? self::srcset($media) : null,
            'placeholder' => $media === null,
        ];
    }

    /**
     * Main image first, then the gallery.
     *
     * @return list<array{src: string, srcset: ?string, full: string, thumb: string}>
     */
    public static function gallery(Product $product): array
    {
        $items = [];

        foreach (array_filter([$product->getFirstMedia('main'), ...$product->getMedia('gallery')->all()]) as $media) {
            $items[] = [
                'src' => self::url($media, 'card'),
                'srcset' => self::srcset($media),
                'full' => self::url($media, 'large'),
                'thumb' => self::url($media, 'thumb'),
            ];
        }

        if ($items === []) {
            $placeholder = $product->placeholderUrl();
            $items[] = ['src' => $placeholder, 'srcset' => null, 'full' => $placeholder, 'thumb' => $placeholder];
        }

        return $items;
    }

    public static function srcset(Media $media): ?string
    {
        $candidates = [];

        foreach (self::WIDTHS as $name => $width) {
            if ($media->hasGeneratedConversion($name)) {
                $candidates[] = $media->getUrl($name).' '.$width.'w';
            }
        }

        return $candidates === [] ? null : implode(', ', $candidates);
    }

    private static function url(Media $media, string $conversion): string
    {
        return $media->hasGeneratedConversion($conversion) ? $media->getUrl($conversion) : $media->getUrl();
    }
}
