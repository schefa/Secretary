<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Utilities;

/**
 * What the edit form shows after a failed save: Joomla keeps the filtered
 * data, which the cleaner filter has HTML-encoded. Up to 4.4.0 the form showed
 * "M&uuml;ller", and saving it again stored "M&amp;uuml;ller".
 */
final class RestoreTypedTest extends TestCase
{
    public function testPutsBackWhatTheCleanerFilterEncoded()
    {
        $typed = ['lastname' => 'Müller & Söhne', 'street' => 'Hauptstraße 1'];
        $kept = ['lastname' => Utilities::cleaner($typed['lastname']), 'street' => Utilities::cleaner($typed['street'])];

        $this->assertSame('M&uuml;ller &amp; S&ouml;hne', $kept['lastname']);
        $this->assertSame($typed, Utilities::restoreTyped($kept, $typed));
    }

    public function testRestoresQuotesBackslashesAndTypedEntitiesExactly()
    {
        foreach (['O\'Neil "Ltd"', 'C:\\Rechnungen', 'Tom &amp; Jerry'] as $typed)
        {
            $kept = ['title' => Utilities::cleaner($typed)];
            $this->assertSame(['title' => $typed], Utilities::restoreTyped($kept, ['title' => $typed]));
        }
    }

    public function testLeavesWhatOtherFiltersMade()
    {
        $kept = ['id' => 0, 'catid' => 4, 'created' => '2026-12-13 00:00:00', 'note' => 'a b'];
        $typed = ['id' => '0', 'catid' => '4abc', 'created' => '13.12.2026', 'note' => '<b>a</b> b'];

        $this->assertSame($kept, Utilities::restoreTyped($kept, $typed));
    }

    public function testLeavesDataAfterAFailedValidationAsTyped()
    {
        // Then Joomla keeps what was typed, nothing to undo.
        $typed = ['title' => 'R&D', 'nr' => 'R&D-1'];

        $this->assertSame($typed, Utilities::restoreTyped($typed, $typed));
    }

    public function testKeepsFieldsThatWereNotPosted()
    {
        $kept = ['tags' => [], 'asset_id' => 7, 'title' => 'x'];

        $this->assertSame($kept, Utilities::restoreTyped($kept, ['title' => 'x']));
    }

    public function testWorksInFieldGroups()
    {
        $typed = ['fields' => ['note' => 'Größe & Gewicht'], 'subject' => ['1', 'Müller']];
        $kept = ['fields' => ['note' => Utilities::cleaner('Größe & Gewicht')], 'subject' => ['1', Utilities::cleaner('Müller')]];

        $this->assertSame($typed, Utilities::restoreTyped($kept, $typed));
    }
}
