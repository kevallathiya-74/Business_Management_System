<?php

namespace App\Services\Barcode;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Picqer\Barcode\BarcodeGeneratorSVG;

class BarcodeService
{
    public const FORMAT_CODE_128 = 'CODE_128';

    public const FORMAT_EAN_13 = 'EAN_13';

    public const FORMAT_EAN_8 = 'EAN_8';

    public const SOURCE_SYSTEM = 'system';

    public const SOURCE_MANUFACTURER = 'manufacturer';

    /** @var list<string> */
    public const SUPPORTED_FORMATS = [
        self::FORMAT_CODE_128,
        self::FORMAT_EAN_13,
        self::FORMAT_EAN_8,
    ];

    /** @var list<string> */
    public const SUPPORTED_SOURCES = [
        self::SOURCE_SYSTEM,
        self::SOURCE_MANUFACTURER,
    ];

    public function normalize(string $value, string $format = self::FORMAT_CODE_128): string
    {
        $trimmed = trim($value);

        if ($format === self::FORMAT_EAN_13 || $format === self::FORMAT_EAN_8) {
            return preg_replace('/\s+/', '', $trimmed) ?? $trimmed;
        }

        return $trimmed;
    }

    public function validationError(string $value, string $format = self::FORMAT_CODE_128): ?string
    {
        if (! in_array($format, self::SUPPORTED_FORMATS, true)) {
            return 'Unsupported barcode format.';
        }

        $normalized = $this->normalize($value, $format);

        if ($normalized === '') {
            return 'Barcode value cannot be empty.';
        }

        if ($format === self::FORMAT_CODE_128) {
            if (strlen($normalized) > 80 || ! preg_match('/^[\x20-\x7E]{1,80}$/', $normalized)) {
                return 'CODE_128 barcodes must be 1 to 80 printable ASCII characters.';
            }

            return null;
        }

        $expectedLength = $format === self::FORMAT_EAN_13 ? 13 : 8;

        if (! preg_match('/^\d{'.$expectedLength.'}$/', $normalized)) {
            return "{$format} barcodes must be exactly {$expectedLength} numeric digits.";
        }

        if (! $this->hasValidEanCheckDigit($normalized)) {
            return "Invalid {$format} check digit.";
        }

        return null;
    }

    public function isValid(string $value, string $format = self::FORMAT_CODE_128): bool
    {
        return $this->validationError($value, $format) === null;
    }

    public function hasValidEanCheckDigit(string $digits): bool
    {
        $length = strlen($digits);
        if (! in_array($length, [8, 13], true) || ! ctype_digit($digits)) {
            return false;
        }

        $payloadLength = $length - 1;
        $sum = 0;

        for ($i = 0; $i < $payloadLength; $i++) {
            $digit = (int) $digits[$i];
            // Weight 3 on odd positions from the right (excluding check digit).
            $positionFromRight = $payloadLength - $i;
            $weight = ($positionFromRight % 2 === 1) ? 3 : 1;
            $sum += $digit * $weight;
        }

        $expectedCheckDigit = (10 - ($sum % 10)) % 10;

        return $expectedCheckDigit === (int) $digits[$payloadLength];
    }

    public function generateInternalBarcode(
        int $businessId,
        ?string $sku = null,
        ?int $ignoreProductId = null,
    ): string {
        return DB::transaction(function () use ($businessId, $sku, $ignoreProductId): string {
            if ($sku !== null) {
                $candidateSku = $this->normalize($sku, self::FORMAT_CODE_128);
                if (
                    $candidateSku !== ''
                    && $this->isValid($candidateSku, self::FORMAT_CODE_128)
                    && ! $this->barcodeExists($businessId, $candidateSku, $ignoreProductId)
                ) {
                    return $candidateSku;
                }
            }

            $sequence = (int) (Product::withTrashed()
                ->where('business_id', $businessId)
                ->max('id') ?? 0) + 1;

            for ($attempt = 0; $attempt < 500; $attempt++) {
                $candidate = sprintf('ABM-%d-%06d', $businessId, $sequence + $attempt);
                if (! $this->barcodeExists($businessId, $candidate, $ignoreProductId)) {
                    return $candidate;
                }
            }

            throw new InvalidArgumentException('Unable to generate a unique internal barcode.');
        });
    }

    public function renderSvg(
        string $value,
        string $format = self::FORMAT_CODE_128,
        float $widthFactor = 2.0,
        float $height = 48.0,
        string $foregroundColor = '#0f172a',
        int $quietZoneX = 14,
        int $quietZoneY = 6,
    ): string {
        $error = $this->validationError($value, $format);
        if ($error !== null) {
            throw new InvalidArgumentException($error);
        }

        $normalized = $this->normalize($value, $format);
        $generator = new BarcodeGeneratorSVG;
        $rawSvg = $generator->getBarcode(
            $normalized,
            $this->mapPicqerType($format),
            $widthFactor,
            $height,
            $foregroundColor
        );

        // Strip standalone XML/DOCTYPE declarations so SVG embeds cleanly inline in HTML/JSON.
        $inlineSvg = preg_replace('/<\?xml[^>]*\?>\s*|<!DOCTYPE[^>]*>\s*/i', '', $rawSvg) ?? $rawSvg;

        return $this->applyQuietZone($inlineSvg, $quietZoneX, $quietZoneY);
    }

    private function barcodeExists(int $businessId, string $barcode, ?int $ignoreProductId = null): bool
    {
        return Product::withTrashed()
            ->where('business_id', $businessId)
            ->where('barcode', $barcode)
            ->when($ignoreProductId !== null, fn ($q) => $q->where('id', '!=', $ignoreProductId))
            ->exists();
    }

    private function mapPicqerType(string $format): string
    {
        return match ($format) {
            self::FORMAT_CODE_128 => BarcodeGeneratorSVG::TYPE_CODE_128,
            self::FORMAT_EAN_13 => BarcodeGeneratorSVG::TYPE_EAN_13,
            self::FORMAT_EAN_8 => BarcodeGeneratorSVG::TYPE_EAN_8,
            default => throw new InvalidArgumentException("Unsupported barcode format: {$format}"),
        };
    }

    private function applyQuietZone(string $svg, int $quietZoneX, int $quietZoneY): string
    {
        if (! preg_match('/<svg\s+width="([0-9.]+)"\s+height="([0-9.]+)"\s+viewBox="0 0 ([0-9.]+) ([0-9.]+)"([^>]*)>/i', $svg, $matches)) {
            return $svg;
        }

        $innerWidth = (float) $matches[3];
        $innerHeight = (float) $matches[4];
        $outerWidth = $innerWidth + (2 * $quietZoneX);
        $outerHeight = $innerHeight + (2 * $quietZoneY);
        $extraAttrs = $matches[5];

        $newOpeningTag = sprintf(
            '<svg width="%s" height="%s" viewBox="0 0 %s %s"%s role="img" style="max-width: 100%%; height: auto;">',
            $outerWidth,
            $outerHeight,
            $outerWidth,
            $outerHeight,
            $extraAttrs
        );

        $svg = preg_replace('/<svg[^>]*>/', $newOpeningTag, $svg, 1) ?? $svg;
        $svg = preg_replace(
            '/(<g\s+id="bars"[^>]*>)/',
            '<rect width="100%" height="100%" fill="#ffffff" />'."\n\t".'<g transform="translate('.$quietZoneX.', '.$quietZoneY.')">$1',
            $svg,
            1
        ) ?? $svg;

        return preg_replace('/<\/svg>/', "\t</g>\n</svg>", $svg, 1) ?? $svg;
    }
}
