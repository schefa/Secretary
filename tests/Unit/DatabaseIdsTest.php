<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Database;

/**
 * Database::ids() is what stands between a posted cid[] and the SQL of
 * checkin, batch, updateProducts and updateRepetitions. Only the integer it
 * returns may reach a query.
 */
final class DatabaseIdsTest extends TestCase
{
    public function testKeepsPlainIdsAsIntegers()
    {
        $this->assertSame([3, 12, 7], Database::ids(['3', '12', 7]));
    }

    public function testCastsAnInjectedValueDownToItsLeadingNumber()
    {
        $this->assertSame([1], Database::ids(['1) AND (SELECT 1 FROM (SELECT SLEEP(5))a) AND (1']));
    }

    public function testDropsValuesWithoutALeadingId()
    {
        $this->assertSame([], Database::ids(['0) OR SLEEP(5) OR (0', 'abc', '', '0', '-4', null, false]));
    }

    public function testDropsNestedArraysInsteadOfTurningThemIntoOne()
    {
        // ArrayHelper::toInteger() would make (int) array(...) = 1 out of it.
        $this->assertSame([5], Database::ids([['9'], 'task' => ['8'], '5']));
    }

    public function testRemovesDuplicatesAndReindexes()
    {
        $this->assertSame([4, 2], Database::ids([3 => '4', 7 => '2', 9 => '4']));
    }

    public function testAcceptsASingleId()
    {
        $this->assertSame([42], Database::ids('42'));
        $this->assertSame([], Database::ids(null));
    }
}
