<?php

namespace App\Services\GST;

use InvalidArgumentException;

class GstCalculatorService
{
    private const MONEY_SCALE = 2;
    private const CALC_SCALE = 8;

    /**
     * Determine whether a supply is inter-state (IGST) or intra-state (CGST + SGST).
     */
    public function isInterstate(?string $originStateCode, ?string $placeOfSupplyStateCode): bool
    {
        $origin = $this->normalizeStateCode($originStateCode);
        $destination = $this->normalizeStateCode($placeOfSupplyStateCode);

        if ($origin === '' || $destination === '') {
            return false;
        }

        return $origin !== $destination;
    }

    /**
     * Calculate Indian GST for a single line item using bcmath decimal-safe rounding.
     * Discounts are applied before tax. Supports tax-exclusive and tax-inclusive pricing.
     *
     * @return array{
     *   is_interstate: bool,
     *   subtotal: string,
     *   discount_amount: string,
     *   taxable_amount: string,
     *   cgst_rate: string,
     *   sgst_rate: string,
     *   igst_rate: string,
     *   cess_rate: string,
     *   cgst_amount: string,
     *   sgst_amount: string,
     *   igst_amount: string,
     *   cess_amount: string,
     *   total_tax: string,
     *   total_amount: string
     * }
     */
    public function calculateLine(
        float|string $quantity,
        float|string $unitPrice,
        float|string $gstRatePercent,
        bool $isInterstate,
        bool $isTaxInclusive = false,
        float|string $discountPercent = '0',
        float|string $discountAmount = '0',
        float|string $cessRatePercent = '0',
    ): array {
        $qty = $this->toDecimalString($quantity);
        $price = $this->toDecimalString($unitPrice);
        $gstRate = $this->toDecimalString($gstRatePercent);
        $cessRate = $this->toDecimalString($cessRatePercent);
        $discPct = $this->toDecimalString($discountPercent);
        $discAmt = $this->toDecimalString($discountAmount);

        if (bccomp($qty, '0', self::CALC_SCALE) < 0 || bccomp($price, '0', self::CALC_SCALE) < 0) {
            throw new InvalidArgumentException('Quantity and unit price cannot be negative.');
        }

        if (bccomp($gstRate, '0', self::CALC_SCALE) < 0 || bccomp($cessRate, '0', self::CALC_SCALE) < 0) {
            throw new InvalidArgumentException('GST and Cess rates cannot be negative.');
        }

        $gross = bcmul($qty, $price, self::CALC_SCALE);

        if (bccomp($discPct, '0', self::CALC_SCALE) > 0) {
            $rawDiscount = bcdiv(bcmul($gross, $discPct, self::CALC_SCALE), '100', self::CALC_SCALE);
        } else {
            $rawDiscount = $discAmt;
        }

        if (bccomp($rawDiscount, $gross, self::CALC_SCALE) > 0) {
            $rawDiscount = $gross;
        }

        if (bccomp($rawDiscount, '0', self::CALC_SCALE) < 0) {
            $rawDiscount = '0';
        }

        $netLine = bcsub($gross, $rawDiscount, self::CALC_SCALE);
        $totalTaxPercent = bcadd($gstRate, $cessRate, self::CALC_SCALE);

        if ($isTaxInclusive && bccomp($totalTaxPercent, '0', self::CALC_SCALE) > 0) {
            $divisor = bcadd('1', bcdiv($totalTaxPercent, '100', self::CALC_SCALE), self::CALC_SCALE);
            $taxableRaw = bcdiv($netLine, $divisor, self::CALC_SCALE);
            $taxableAmount = $this->bcRound($taxableRaw, self::MONEY_SCALE);
            $discountRounded = $this->bcRound(bcdiv($rawDiscount, $divisor, self::CALC_SCALE), self::MONEY_SCALE);
            $subtotal = bcadd($taxableAmount, $discountRounded, self::MONEY_SCALE);
        } else {
            $subtotal = $this->bcRound($gross, self::MONEY_SCALE);
            $discountRounded = $this->bcRound($rawDiscount, self::MONEY_SCALE);
            $taxableAmount = $this->bcRound(bcsub($subtotal, $discountRounded, self::CALC_SCALE), self::MONEY_SCALE);
        }

        if ($isInterstate) {
            $cgstRate = '0.00';
            $sgstRate = '0.00';
            $igstRate = $this->bcRound($gstRate, self::MONEY_SCALE);
            $cgstAmount = '0.00';
            $sgstAmount = '0.00';
            $igstAmount = $this->bcRound(
                bcdiv(bcmul($taxableAmount, $igstRate, self::CALC_SCALE), '100', self::CALC_SCALE),
                self::MONEY_SCALE
            );
        } else {
            $halfRate = bcdiv($gstRate, '2', self::CALC_SCALE);
            $cgstRate = $this->bcRound($halfRate, self::MONEY_SCALE);
            $sgstRate = $this->bcRound($halfRate, self::MONEY_SCALE);
            $igstRate = '0.00';
            $cgstAmount = $this->bcRound(
                bcdiv(bcmul($taxableAmount, $halfRate, self::CALC_SCALE), '100', self::CALC_SCALE),
                self::MONEY_SCALE
            );
            $sgstAmount = $this->bcRound(
                bcdiv(bcmul($taxableAmount, $halfRate, self::CALC_SCALE), '100', self::CALC_SCALE),
                self::MONEY_SCALE
            );
            $igstAmount = '0.00';
        }

        $cessRateRounded = $this->bcRound($cessRate, self::MONEY_SCALE);
        $cessAmount = $this->bcRound(
            bcdiv(bcmul($taxableAmount, $cessRate, self::CALC_SCALE), '100', self::CALC_SCALE),
            self::MONEY_SCALE
        );

        $totalTax = bcadd(
            bcadd($cgstAmount, $sgstAmount, self::MONEY_SCALE),
            bcadd($igstAmount, $cessAmount, self::MONEY_SCALE),
            self::MONEY_SCALE
        );

        $totalAmount = bcadd($taxableAmount, $totalTax, self::MONEY_SCALE);

        return [
            'is_interstate' => $isInterstate,
            'subtotal' => $subtotal,
            'discount_amount' => $discountRounded,
            'taxable_amount' => $taxableAmount,
            'cgst_rate' => $cgstRate,
            'sgst_rate' => $sgstRate,
            'igst_rate' => $igstRate,
            'cess_rate' => $cessRateRounded,
            'cgst_amount' => $cgstAmount,
            'sgst_amount' => $sgstAmount,
            'igst_amount' => $igstAmount,
            'cess_amount' => $cessAmount,
            'total_tax' => $totalTax,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Aggregate calculated line totals into document-level GST totals.
     *
     * @param  array<int, array<string, mixed>>  $calculatedLines
     * @return array{
     *   subtotal: string,
     *   discount_amount: string,
     *   taxable_amount: string,
     *   cgst_amount: string,
     *   sgst_amount: string,
     *   igst_amount: string,
     *   cess_amount: string,
     *   total_tax: string,
     *   round_off: string,
     *   total_amount: string
     * }
     */
    public function calculateDocument(array $calculatedLines, bool $applyRoundOff = true): array
    {
        $totals = [
            'subtotal' => '0.00',
            'discount_amount' => '0.00',
            'taxable_amount' => '0.00',
            'cgst_amount' => '0.00',
            'sgst_amount' => '0.00',
            'igst_amount' => '0.00',
            'cess_amount' => '0.00',
            'total_tax' => '0.00',
            'total_amount' => '0.00',
        ];

        foreach ($calculatedLines as $line) {
            foreach ($totals as $key => $sum) {
                $totals[$key] = bcadd($sum, $this->bcRound((string) ($line[$key] ?? '0'), self::MONEY_SCALE), self::MONEY_SCALE);
            }
        }

        $roundOff = '0.00';
        if ($applyRoundOff) {
            $roundedGrandTotal = $this->bcRound($totals['total_amount'], 0);
            $roundedGrandTotalFormatted = $this->bcRound($roundedGrandTotal, self::MONEY_SCALE);
            $roundOff = bcsub($roundedGrandTotalFormatted, $totals['total_amount'], self::MONEY_SCALE);
            $totals['total_amount'] = $roundedGrandTotalFormatted;
        }

        return [
            'subtotal' => $totals['subtotal'],
            'discount_amount' => $totals['discount_amount'],
            'taxable_amount' => $totals['taxable_amount'],
            'cgst_amount' => $totals['cgst_amount'],
            'sgst_amount' => $totals['sgst_amount'],
            'igst_amount' => $totals['igst_amount'],
            'cess_amount' => $totals['cess_amount'],
            'total_tax' => $totals['total_tax'],
            'round_off' => $roundOff,
            'total_amount' => $totals['total_amount'],
        ];
    }

    private function normalizeStateCode(?string $code): string
    {
        $trimmed = trim((string) $code);
        if ($trimmed === '') {
            return '';
        }

        return str_pad($trimmed, 2, '0', STR_PAD_LEFT);
    }

    private function toDecimalString(float|string $value): string
    {
        $str = trim((string) $value);
        if ($str === '' || ! is_numeric($str)) {
            return '0';
        }

        return $str;
    }

    private function bcRound(string $number, int $precision): string
    {
        $negative = str_starts_with($number, '-');
        $abs = ltrim($number, '+-');
        if ($abs === '' || ! is_numeric($abs)) {
            $abs = '0';
        }

        $factor = '0.' . str_repeat('0', $precision) . '5';
        $adjusted = bcadd($abs, $factor, $precision + 2);
        $rounded = bcadd($adjusted, '0', $precision);

        if ($negative && bccomp($rounded, '0', $precision) !== 0) {
            return '-' . $rounded;
        }

        return $rounded;
    }
}
