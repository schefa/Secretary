const { describe, test } = require("node:test");
const assert = require("node:assert/strict");
const TaxCalc = require("../../com_secretary/media/js/secretary.taxcalc.js");

// Passes when actual rounds to expected at `digits` decimal places.
function assertCloseTo(actual, expected, digits) {
    assert.equal(typeof actual, "number");
    const tolerance = Math.pow(10, -digits) / 2;
    assert.ok(Math.abs(actual - expected) < tolerance, `${actual} is not within ${tolerance} of ${expected}`);
}

describe("lineTax", () => {
    test("inclusive: extracts the tax already contained in a gross amount", () => {
        // 119 gross at 19% VAT contains exactly 19 of tax (100 net + 19 tax).
        assertCloseTo(TaxCalc.lineTax(TaxCalc.TAX_INCLUSIVE, 119, 19, 1), 19, 10);
    });

    test("exclusive: adds tax on top of a net amount", () => {
        assertCloseTo(TaxCalc.lineTax(TaxCalc.TAX_EXCLUSIVE, 100, 19, 1), 19, 10);
    });

    test("applies the discount factor", () => {
        assertCloseTo(TaxCalc.lineTax(TaxCalc.TAX_EXCLUSIVE, 100, 19, 0.9), 17.1, 10);
    });

    test("a zero or missing tax rate yields no tax", () => {
        assert.equal(TaxCalc.lineTax(TaxCalc.TAX_EXCLUSIVE, 100, 0, 1), 0);
        assert.equal(TaxCalc.lineTax(TaxCalc.TAX_EXCLUSIVE, 100, undefined, 1), 0);
    });

    test("a zero line total yields no tax even with a rate set", () => {
        assert.equal(TaxCalc.lineTax(TaxCalc.TAX_EXCLUSIVE, 0, 19, 1), 0);
    });

    test("taxtype 0 (no tax) always yields 0", () => {
        assert.equal(TaxCalc.lineTax(TaxCalc.TAX_NONE, 100, 19, 1), 0);
    });
});

describe("aggregateTaxes", () => {
    test("no tax: returns 0 total and no breakdown regardless of items", () => {
        const result = TaxCalc.aggregateTaxes(TaxCalc.TAX_NONE, [{ total: 100, taxRate: 19 }], 0);
        assert.equal(result.taxTotal, 0);
        assert.deepEqual(result.byRate, {});
    });

    test("groups items by tax rate and sums each group", () => {
        const items = [
            { total: 100, taxRate: 19 },
            { total: 50, taxRate: 19 },
            { total: 100, taxRate: 7 },
        ];
        const result = TaxCalc.aggregateTaxes(TaxCalc.TAX_EXCLUSIVE, items, 0);
        assertCloseTo(result.byRate["19"], 28.5, 10); // (100+50) * 0.19
        assertCloseTo(result.byRate["7"], 7, 10);
        assertCloseTo(result.taxTotal, 35.5, 10);
    });

    test("items without a positive tax rate (e.g. linked sub-documents) are skipped", () => {
        const items = [
            { total: 100, taxRate: 19 },
            { total: 250, taxRate: undefined }, // sub-document row: no taxrate input
            { total: 80, taxRate: 0 },
        ];
        const result = TaxCalc.aggregateTaxes(TaxCalc.TAX_EXCLUSIVE, items, 0);
        assert.deepEqual(result.byRate, { 19: 19 });
        assertCloseTo(result.taxTotal, 19, 10);
    });

    test("non-array input is treated as no items", () => {
        assert.deepEqual(TaxCalc.aggregateTaxes(TaxCalc.TAX_EXCLUSIVE, null, 0), { taxTotal: 0, byRate: {} });
    });
});

describe("computeDocumentTotals - no tax (taxtype 0)", () => {
    test("subtotal and total equal the (discounted) sum, tax is exactly 0", () => {
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_NONE, [{ total: 100, taxRate: 19 }], {});
        assert.equal(totals.taxTotal, 0);
        assert.equal(totals.subtotal, 100);
        assert.equal(totals.total, 100);
        assert.deepEqual(totals.byRate, {});
    });
});

describe("computeDocumentTotals - inclusive tax (taxtype 1)", () => {
    test("single rate, no discount: splits gross into net + tax", () => {
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_INCLUSIVE, [{ total: 119, taxRate: 19 }], {});
        assert.equal(totals.total, 119);
        assert.equal(totals.subtotal, 100);
        assert.equal(totals.taxTotal, 19);
    });

    test("percentage discount reduces net, tax and gross consistently", () => {
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_INCLUSIVE, [{ total: 119, taxRate: 19 }], {
            percent: 10,
        });
        // 10% off 119 gross -> 107.10 gross, still 19% VAT inside.
        assert.equal(totals.total, 107.1);
        assert.equal(totals.subtotal, 90);
        assert.equal(totals.taxTotal, 17.1);
    });

    test("absolute discount amount produces the same result as the equivalent percentage", () => {
        const byAmount = TaxCalc.computeDocumentTotals(TaxCalc.TAX_INCLUSIVE, [{ total: 119, taxRate: 19 }], {
            amount: 11.9,
        });
        const byPercent = TaxCalc.computeDocumentTotals(TaxCalc.TAX_INCLUSIVE, [{ total: 119, taxRate: 19 }], {
            percent: 10,
        });
        assert.equal(byAmount.total, byPercent.total);
        assert.equal(byAmount.subtotal, byPercent.subtotal);
        assert.equal(byAmount.taxTotal, byPercent.taxTotal);
        assertCloseTo(byAmount.discountPercent, 10, 10);
    });

    test("mixed tax rates: subtotal + taxTotal reconstructs the discounted gross total", () => {
        const items = [
            { total: 119, taxRate: 19 }, // net 100, tax 19
            { total: 107, taxRate: 7 }, // net 100, tax 7
        ];
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_INCLUSIVE, items, { percent: 10 });
        assertCloseTo(totals.total, totals.subtotal + totals.taxTotal, 2);
        assertCloseTo(totals.byRate["19"], 17.1, 2);
        assertCloseTo(totals.byRate["7"], 6.3, 2);
    });
});

describe("computeDocumentTotals - exclusive tax (taxtype 2)", () => {
    test("single rate, no discount: adds tax on top of net", () => {
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_EXCLUSIVE, [{ total: 100, taxRate: 19 }], {});
        assert.equal(totals.subtotal, 100);
        assert.equal(totals.taxTotal, 19);
        assert.equal(totals.total, 119);
    });

    test("percentage discount is applied to net before tax is added", () => {
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_EXCLUSIVE, [{ total: 100, taxRate: 19 }], {
            percent: 10,
        });
        assert.equal(totals.subtotal, 90);
        assert.equal(totals.taxTotal, 17.1);
        assert.equal(totals.total, 107.1);
    });

    test("mixed tax rates with an absolute discount stay internally consistent", () => {
        const items = [
            { total: 100, taxRate: 19 },
            { total: 100, taxRate: 7 },
        ];
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_EXCLUSIVE, items, { amount: 20 });
        assert.equal(totals.subtotal, 180);
        assertCloseTo(totals.byRate["19"], 17.1, 2);
        assertCloseTo(totals.byRate["7"], 6.3, 2);
        assertCloseTo(totals.total, 203.4, 2);
    });

    test("a linked sub-document total (no tax rate) contributes to sum/subtotal only", () => {
        const items = [
            { total: 100, taxRate: 19 }, // regular item, net 100
            { total: 250, taxRate: undefined }, // linked document, already-taxed gross total
        ];
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_EXCLUSIVE, items, {});
        assert.equal(totals.sum, 350);
        assert.equal(totals.subtotal, 350);
        assert.equal(totals.taxTotal, 19); // only the regular item is taxed
        assert.equal(totals.total, 369);
    });
});

describe("computeDocumentTotals - edge cases", () => {
    test("no items: everything is zero, no division by zero artifacts", () => {
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_EXCLUSIVE, [], {});
        assert.equal(totals.sum, 0);
        assert.equal(totals.subtotal, 0);
        assert.equal(totals.total, 0);
        assert.equal(totals.taxTotal, 0);
    });

    test("an absolute discount with a zero sum does not produce Infinity/NaN", () => {
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_EXCLUSIVE, [], { amount: 5 });
        assert.ok(Number.isFinite(totals.discountPercent));
        assert.ok(!Number.isNaN(totals.discountPercent));
        assert.equal(totals.discountPercent, 0);
    });

    test("string-typed DOM values (as jQuery .val() returns) are handled like numbers", () => {
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_EXCLUSIVE, [{ total: "100.00", taxRate: "19" }], {
            percent: "10",
        });
        assert.equal(totals.subtotal, 90);
        assert.equal(totals.taxTotal, 17.1);
    });

    test("rounding: totals never carry more than cent precision", () => {
        const items = [
            { total: 10, taxRate: 19 },
            { total: 10, taxRate: 19 },
            { total: 10, taxRate: 19 },
        ];
        const totals = TaxCalc.computeDocumentTotals(TaxCalc.TAX_EXCLUSIVE, items, {});
        assert.equal(totals.taxTotal, Math.round(totals.taxTotal * 100) / 100);
        assert.equal(totals.total, Math.round(totals.total * 100) / 100);
    });
});
