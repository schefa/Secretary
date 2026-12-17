<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Helpers\Products;

/**
 * Taking a document out of a product's history, before it is counted again
 * or when it is deleted. An entry is
 * [line, quantity, price, net amount, category, usage (1 sold, 2 bought)].
 */
final class ProductsHistoryTest extends TestCase
{
    public function testTakesOutOnlyTheDocumentAndTellsWhatItHadAdded()
    {
        $history = [['200' => [0, '2', '10', 20, '2', 1]], ['100' => [0, 3, 5, 15, 2, 1]]];

        $this->assertSame([[$history[1]], [1 => [2.0, 20.0], 2 => [0.0, 0.0]]], Products::removeFromHistory($history, 200));
    }

    public function testCountsEachEntryByItsOwnUsage()
    {
        $history = [['200' => [0, 2, 10, 20, 2, 2]], ['200' => [1, 1, 4, 4, 2, 1]]];

        $this->assertSame([[], [1 => [1.0, 4.0], 2 => [2.0, 20.0]]], Products::removeFromHistory($history, 200, 1));
    }

    public function testEntriesWithoutAUsageTakeTheGivenOne()
    {
        [$left, $added] = Products::removeFromHistory([['200' => [0, '4', '2', 8]]], '200', 2);

        $this->assertSame([], $left);
        $this->assertSame([1 => [0.0, 0.0], 2 => [4.0, 8.0]], $added);
    }

    public function testClosesGapsAndCopesWithEmptyValues()
    {
        $history = [3 => ['200' => [0, '', '', '', 2, 1]], 7 => [], 9 => ['100' => [0, 1, 1, 1, 2, 1]]];

        $this->assertSame([[$history[9]], [1 => [0.0, 0.0], 2 => [0.0, 0.0]]], Products::removeFromHistory($history, 200));
    }

    public function testAnUnknownDocumentChangesNothing()
    {
        $history = [['100' => [0, 1, 1, 1, 2, 1]]];

        $this->assertSame([$history, [1 => [0.0, 0.0], 2 => [0.0, 0.0]]], Products::removeFromHistory($history, 200));
    }
}
