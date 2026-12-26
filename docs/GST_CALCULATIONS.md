# Indian GST Calculations

Implemented in `App\Services\GST\GstCalculatorService` using PHP `bcmath` (`CALC_SCALE = 8`, `MONEY_SCALE = 2`) with half-up rounding (`bcRound`).

---

## 1. Intra-State vs Inter-State Determination

`isInterstate(?string $originStateCode, ?string $placeOfSupplyStateCode): bool`

- Normalizes both 2-digit Indian state codes (left-padded with `0`).
- If either code is empty, defaults to `false` (intra-state).
- **Inter-state (`origin !== destination`):** Applies **IGST** at the full GST rate (`cgst_rate = 0.00`, `sgst_rate = 0.00`).
- **Intra-state (`origin === destination`):** Splits GST equally into **CGST + SGST** (`gstRate / 2` each, `igst_rate = 0.00`).

---

## 2. Line-Level Calculation (`calculateLine`)

1. **Gross:** `gross = quantity * unitPrice`
2. **Discount (always applied before tax):**
    - If `discountPercent > 0`: `rawDiscount = (gross * discountPercent) / 100`
    - Else: `rawDiscount = discountAmount`
    - Clamped to `[0, gross]`
    - `netLine = gross - rawDiscount`
3. **Tax-Exclusive vs Tax-Inclusive:**
    - **Tax-Exclusive (`isTaxInclusive = false`):**
        - `subtotal = round(gross, 2)`
        - `discount_amount = round(rawDiscount, 2)`
        - `taxable_amount = round(subtotal - discount_amount, 2)`
    - **Tax-Inclusive (`isTaxInclusive = true` and `gstRate + cessRate > 0`):**
        - `divisor = 1 + (gstRate + cessRate) / 100`
        - `taxable_amount = round(netLine / divisor, 2)`
        - `discount_amount = round(rawDiscount / divisor, 2)`
        - `subtotal = taxable_amount + discount_amount`
4. **Tax Amounts:**
    - **Inter-state:** `igst_amount = round(taxable_amount * igst_rate / 100, 2)`
    - **Intra-state:** `cgst_amount = round(taxable_amount * (gstRate / 2) / 100, 2)`, `sgst_amount = round(taxable_amount * (gstRate / 2) / 100, 2)`
    - **Cess:** `cess_amount = round(taxable_amount * cessRate / 100, 2)`
    - `total_tax = cgst_amount + sgst_amount + igst_amount + cess_amount`
    - `total_amount = taxable_amount + total_tax`

---

## 3. Document-Level Aggregation (`calculateDocument`)

- Sums `subtotal`, `discount_amount`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `cess_amount`, `total_tax`, and `total_amount` across all calculated lines at `MONEY_SCALE = 2`.
- When `$applyRoundOff = true` (default): rounds `total_amount` to the nearest whole rupee (`precision = 0`) and records `round_off = roundedGrandTotal - rawTotalAmount`.
