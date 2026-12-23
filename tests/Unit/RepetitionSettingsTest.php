<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Helpers\Times;

/**
 * A repetition as posted and stored goes into the forms and into the date of
 * the next entry as it is: its numbers must be numbers, its unit one the
 * forms offer. Up to 4.7.0 they were stored as posted.
 */
final class RepetitionSettingsTest extends TestCase
{
    public function testTheNumbersAreNumbers()
    {
        $this->assertSame(
            array('check' => 1, 'endTime' => 2, 'zyklus' => 3, 'type' => 'weeks'),
            Times::repetitionSettings(array('check' => '1', 'endTime' => '2" onfocus="x', 'zyklus' => '3 months', 'type' => 'weeks'))
        );
    }

    public function testTheUnitIsOneTheFormsOffer()
    {
        $this->assertSame('months', Times::repetitionSettings(array('type' => 'months'))['type']);
        $this->assertSame('days', Times::repetitionSettings(array('type' => 'weeks 1 year'))['type']);
        $this->assertSame('days', Times::repetitionSettings(array('type' => array('weeks')))['type']);
    }

    public function testStoredAsAnObjectOrNotAtAll()
    {
        $this->assertSame(
            array('check' => 0, 'endTime' => 0, 'zyklus' => 0, 'type' => 'days'),
            Times::repetitionSettings(null)
        );
        $this->assertSame(
            array('check' => 0, 'endTime' => 0, 'zyklus' => 4, 'type' => 'days'),
            Times::repetitionSettings((object) array('check' => 2, 'endTime' => -5, 'zyklus' => 4))
        );
    }
}
