<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Helpers\Times;

/**
 * The dates of the copies a repetition makes. Up to 4.5.1 every caller
 * counted them in its own loop: the first repetition that ended before today
 * moved "today" back for all the ones after it, and an interval that did not
 * move on never ended the loop.
 */
final class RepetitionDatesTest extends TestCase
{
    private static function repetition($next, $end, $interval = '+1 week')
    {
        return (object) array('nextTime' => strtotime($next), 'endTime' => strtotime($end), 'int_in_words' => $interval);
    }

    private static function days(array $dates)
    {
        return array_map(
            function ($date) {
                return date('Y-m-d', $date);
            },
            $dates
        );
    }

    public function testUpToTheDayAsked()
    {
        $repetition = self::repetition('2026-01-05', '2026-03-30');

        $this->assertSame(
            array('2026-01-05', '2026-01-12', '2026-01-19'),
            self::days(Times::repetitionDates($repetition, strtotime('2026-01-19')))
        );
    }

    public function testNeverPastItsEnd()
    {
        $repetition = self::repetition('2026-01-05', '2026-01-19');

        $this->assertSame(
            array('2026-01-05', '2026-01-12', '2026-01-19'),
            self::days(Times::repetitionDates($repetition, strtotime('2026-06-01')))
        );
    }

    public function testWithoutADayAllThatArePlanned()
    {
        $repetition = self::repetition('2026-01-15', '2026-04-15', '+1 month');

        $this->assertSame(
            array('2026-01-15', '2026-02-15', '2026-03-15', '2026-04-15'),
            self::days(Times::repetitionDates($repetition))
        );
    }

    public function testNoneBeforeTheNextOrAfterTheEnd()
    {
        $this->assertSame(array(), Times::repetitionDates(self::repetition('2026-01-05', '2026-03-30'), strtotime('2026-01-04')));
        // Ended: the next copy would come after its end
        $this->assertSame(array(), Times::repetitionDates(self::repetition('2026-01-12', '2026-01-05'), strtotime('2026-06-01')));
    }

    public function testAnIntervalThatDoesNotMoveOnGivesOneDate()
    {
        foreach (array('+0 days', '-1 week', 'nonsense') as $interval)
        {
            $repetition = self::repetition('2026-01-05', '2026-03-30', $interval);

            $this->assertSame(array('2026-01-05'), self::days(Times::repetitionDates($repetition, strtotime('2026-06-01'))), $interval);
        }
    }
}
