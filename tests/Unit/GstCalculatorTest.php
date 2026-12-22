<?php

namespace Tests\Unit;

use App\Services\GST\GstCalculatorService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class GstCalculatorTest extends TestCase
{
    private GstCalculatorService $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new GstCalculatorService();
    }

    public function test_detects_intra_state_and_inter_state_supply(): void
    {
        $this->assertFalse($this->calculator->isInterstate('24', '24'));
        $this->assertFalse($this->calculator->isInterstate('07', '7'));
        $this->assertFalse($this->calculator->isInterstate('', '24'));
        $this->assertFalse($this->calculator->isInterstate('24', null));

        $this->assertTrue($this->calculator->isInterstate('24', '27'));
        $this->assertTrue($this->calculator->isInterstate('7', '24'));
    }

    public function test_intra_state_tax_exclusive_splits_cgst_and_sgst_equally(): void
    {
        $line = $this->calculator->calculateLine(
            quantity: 2,
            unitPrice: '500.00',
            gstRatePercent: '18',
            isInterstate: false,
            isTaxInclusive: false,
        );

        $this->assertFalse($line['is_interstate']);
        $this->assertSame('1000.00', $line['subtotal']);
        $this->assertSame('0.00', $line['discount_amount']);
        $this->assertSame('1000.00', $line['taxable_amount']);
        $this->assertSame('9.00', $line['cgst_rate']);
        $this->assertSame('9.00', $line['sgst_rate']);
        $this->assertSame('0.00', $line['igst_rate']);
        $this->assertSame('90.00', $line['cgst_amount']);
        $this->assertSame('90.00', $line['sgst_amount']);
        $this->assertSame('0.00', $line['igst_amount']);
        $this->assertSame('180.00', $line['total_tax']);
        $this->assertSame('1180.00', $line['total_amount']);
    }

    public function test_inter_state_tax_exclusive_applies_igst(): void
    {
        $line = $this->calculator->calculateLine(
            quantity: 3,
            unitPrice: '1000.00',
            gstRatePercent: '18',
            isInterstate: true,
            isTaxInclusive: false,
        );

        $this->assertTrue($line['is_interstate']);
        $this->assertSame('3000.00', $line['taxable_amount']);
        $this->assertSame('0.00', $line['cgst_rate']);
        $this->assertSame('0.00', $line['sgst_rate']);
        $this->assertSame('18.00', $line['igst_rate']);
        $this->assertSame('0.00', $line['cgst_amount']);
        $this->assertSame('0.00', $line['sgst_amount']);
        $this->assertSame('540.00', $line['igst_amount']);
        $this->assertSame('540.00', $line['total_tax']);
        $this->assertSame('3540.00', $line['total_amount']);
    }

    public function test_tax_inclusive_pricing_extracts_taxable_value_and_tax(): void
    {
        $line = $this->calculator->calculateLine(
            quantity: 1,
            unitPrice: '1180.00',
            gstRatePercent: '18',
            isInterstate: false,
            isTaxInclusive: true,
        );

        $this->assertSame('1000.00', $line['taxable_amount']);
        $this->assertSame('90.00', $line['cgst_amount']);
        $this->assertSame('90.00', $line['sgst_amount']);
        $this->assertSame('180.00', $line['total_tax']);
        $this->assertSame('1180.00', $line['total_amount']);
    }

    public function test_discount_is_applied_before_tax(): void
    {
        // 2 * 500 = 1000, 10% discount = 100 -> taxable = 900, 18% IGST = 162 -> total = 1062
        $linePercent = $this->calculator->calculateLine(
            quantity: 2,
            unitPrice: '500.00',
            gstRatePercent: '18',
            isInterstate: true,
            isTaxInclusive: false,
            discountPercent: '10',
        );

        $this->assertSame('1000.00', $linePercent['subtotal']);
        $this->assertSame('100.00', $linePercent['discount_amount']);
        $this->assertSame('900.00', $linePercent['taxable_amount']);
        $this->assertSame('162.00', $linePercent['igst_amount']);
        $this->assertSame('1062.00', $linePercent['total_amount']);

        // Fixed discount amount capped at gross
        $lineAmount = $this->calculator->calculateLine(
            quantity: 1,
            unitPrice: '200.00',
            gstRatePercent: '12',
            isInterstate: false,
            isTaxInclusive: false,
            discountAmount: '50.00',
        );

        $this->assertSame('200.00', $lineAmount['subtotal']);
        $this->assertSame('50.00', $lineAmount['discount_amount']);
        $this->assertSame('150.00', $lineAmount['taxable_amount']);
        $this->assertSame('9.00', $lineAmount['cgst_amount']);
        $this->assertSame('9.00', $lineAmount['sgst_amount']);
        $this->assertSame('168.00', $lineAmount['total_amount']);
    }

    public function test_two_decimal_half_up_rounding(): void
    {
        // 1 * 100.555 -> 100.56; 5% GST -> CGST 2.5% of 100.56 = 2.514 -> 2.51
        $line1 = $this->calculator->calculateLine(
            quantity: 1,
            unitPrice: '100.555',
            gstRatePercent: '5',
            isInterstate: false,
        );
        $this->assertSame('100.56', $line1['taxable_amount']);
        $this->assertSame('2.51', $line1['cgst_amount']);
        $this->assertSame('2.51', $line1['sgst_amount']);

        // 1 * 100.00 at 5% intra-state -> 2.5% = 2.50; test exact .xx5 half-up on tax:
        // 1 * 10.50 at 5% IGST -> 0.525 -> half-up to 0.53
        $line2 = $this->calculator->calculateLine(
            quantity: 1,
            unitPrice: '10.50',
            gstRatePercent: '5',
            isInterstate: true,
        );
        $this->assertSame('10.50', $line2['taxable_amount']);
        $this->assertSame('0.53', $line2['igst_amount']);
        $this->assertSame('11.03', $line2['total_amount']);
    }

    public function test_document_aggregation_with_round_off(): void
    {
        $l1 = $this->calculator->calculateLine(1, '10.50', '5', true); // total 11.03
        $l2 = $this->calculator->calculateLine(1, '20.50', '5', true); // 20.50 * 0.05 = 1.025 -> 1.03 -> total 21.53

        $doc = $this->calculator->calculateDocument([$l1, $l2], applyRoundOff: true);
        // 11.03 + 21.53 = 32.56 -> rounds to 33.00, round_off = 0.44
        $this->assertSame('31.00', $doc['taxable_amount']);
        $this->assertSame('1.56', $doc['total_tax']);
        $this->assertSame('0.44', $doc['round_off']);
        $this->assertSame('33.00', $doc['total_amount']);
    }

    public function test_negative_inputs_throw_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->calculateLine(-1, '100', '18', false);
    }
}
