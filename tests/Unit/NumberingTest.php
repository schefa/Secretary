<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Helpers\Numbering;

/**
 * The number a new document or contact gets from its category's format
 * (GitHub issue #4: "the invoice number starts from 1, but I need 101").
 * Up to 4.4.0 the counter was the number of entries in the category plus one
 * plus start, and a taken number was bumped with "+= 1" on the whole string.
 */
final class NumberingTest extends TestCase
{
    public function testCountsFromOne()
    {
        $this->assertSame('1', Numbering::next('{CNT}', []));
        $this->assertSame('RE-1', Numbering::next('RE-{CNT}', []));
    }

    public function testStartIsTheFirstNumber()
    {
        // Was 102: start was added on top of the first number, 1.
        $this->assertSame('101', Numbering::next('{CNT start=101}', []));
        $this->assertSame('RE-101', Numbering::next('RE-{CNT start=101}', []));
    }

    public function testStartZeroOfTheSampleDataCountsFromOne()
    {
        // sample_business.*.sql gives the invoices "{CNT start=0}", written
        // when start was added to the count: its first invoice is 1, not 0.
        $this->assertSame('1', Numbering::next('{CNT start=0}', []));
        $this->assertSame('3', Numbering::next('{CNT start=0}', ['1', '2']));
    }

    public function testStartAllowsSpacesAndCase()
    {
        // Was 1: anything but exactly " start=" lost the start value.
        $this->assertSame('101', Numbering::next('{CNT start = 101}', []));
        $this->assertSame('101', Numbering::next('{cnt START=101}', []));
    }

    public function testContinuesAfterTheHighestNumber()
    {
        $this->assertSame('RE-6', Numbering::next('RE-{CNT}', ['RE-1', 'RE-5', 'RE-2']));
        $this->assertSame('11/2026', Numbering::next('{CNT}/2026', ['9/2026', '10/2026']));
    }

    public function testDoesNotReuseTheNumberOfADeletedEntry()
    {
        // RE-1 deleted: one entry, so the old counter offered RE-2 again and
        // "RE-2" += 1 was a TypeError - the new document form answered 500.
        $this->assertSame('RE-3', Numbering::next('RE-{CNT}', ['RE-2']));
        // A prefix that starts with digits became 2027 instead.
        $this->assertSame('2026-3', Numbering::next('2026-{CNT}', ['2026-2']));
    }

    public function testStartAppliesWhenItIsAboveTheNumbersInUse()
    {
        // The reporter's case: invoices 1 to 20 exist, the next one shall be 101.
        $this->assertSame('101', Numbering::next('{CNT start=101}', array_map('strval', range(1, 20))));
        $this->assertSame('103', Numbering::next('{CNT start=101}', ['101', '102']));
    }

    public function testANewFormatStartsItsOwnCount()
    {
        $this->assertSame('2027-1', Numbering::next('2027-{CNT}', ['2026-1', '2026-2', '2026-40']));
    }

    public function testIgnoresNumbersOfAnotherFormat()
    {
        $this->assertSame('RE-4', Numbering::next('RE-{CNT}', ['RE-3', 'AB-99', 'RE-3a', 'XRE-50', '99', '', null]));
        // The format is matched literally: the dot is not "any character".
        $this->assertSame('R.1', Numbering::next('R.{CNT}', ['RX9']));
    }

    public function testMatchesNumbersAsTheDatabaseComparesThem()
    {
        // Case-insensitive, trailing blanks ignored, leading zeros read as a number.
        $this->assertSame('RE-8', Numbering::next('RE-{CNT}', ['re-7 ']));
        $this->assertSame('RE-8', Numbering::next('RE-{CNT}', ['RE-007']));
        $this->assertSame('Ä-5', Numbering::next('Ä-{CNT}', ['ä-4']));
    }

    public function testABareNumberIsTheStartOfAPlainCounter()
    {
        // Before {CNT}, the field held the start number; the old code then
        // took the first free number from there.
        $this->assertSame('101', Numbering::next('101', []));
        $this->assertSame('103', Numbering::next('101', ['101', '102']));
    }

    public function testAFormatWithoutCounterIsUsedAsItIs()
    {
        $this->assertSame('RE-', Numbering::next('RE-', ['RE-1']));
    }
}
