<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Utilities;
use Secretary\Utilities\Text;

/**
 * Names and notes on their way into a page. Up to 4.4.0 the lists, the detail
 * pages and the documents printed them decoded, so markup in a contact's name
 * ran as a script for everyone who opened the page.
 */
final class TextTest extends TestCase
{
    private const SCRIPT = '<img src=x onerror=alert(1)>';

    public function testANameIsShownAsTyped()
    {
        foreach (['Müller & Söhne', 'O\'Neil "Ltd"', '<St. Martin>', 'Preis < 5', self::SCRIPT] as $typed)
        {
            $html = Text::html(Utilities::cleaner($typed));

            $this->assertSame($typed, html_entity_decode($html, ENT_QUOTES, 'UTF-8'));
            $this->assertDoesNotMatchRegularExpression('/[<>"\']/', $html);
        }
    }

    public function testANameIsTheSameStoredDecodedAndEncodedTwice()
    {
        $html = Text::html('Müller & Söhne');

        $this->assertSame('Müller &amp; Söhne', $html);
        $this->assertSame($html, Text::html('M&uuml;ller &amp; S&ouml;hne'));
        $this->assertSame($html, Text::html('M&amp;uuml;ller &amp;amp; S&amp;ouml;hne'));
        $this->assertSame('', Text::html(null));
    }

    public function testLineBreaks()
    {
        $this->assertSame("a<br />\nb<br />c", Text::html("a\nb&lt;br&gt;c"));
        $this->assertSame("a\nb<br />c", Text::html("a\nb<br/>c", false));
    }

    public function testANoteKeepsItsFormattingWithoutScripts()
    {
        $this->loadJoomlaFilter();

        $this->assertSame("Zahlbar <b>sofort</b><br />\nDanke", Text::formatted("Zahlbar &lt;b&gt;sofort&lt;/b&gt;\nDanke"));

        foreach ([self::SCRIPT, '<script>alert(1)</script>', '<a href="javascript:alert(1)">x</a>', '<svg/onload=alert(1)>', '&amp;lt;img src=x onerror=alert(1)&amp;gt;'] as $script)
        {
            $this->assertDoesNotMatchRegularExpression('/onerror|onload|<script|javascript:/i', Text::formatted($script), $script);
        }
    }

    public function testANoteKeepsTheTextBehindALessThanSign()
    {
        $this->loadJoomlaFilter();

        $this->assertSame('Ab &lt; 5 kg & > 3 kg, &lt;10 Stk.', Text::formatted('Ab &lt; 5 kg &amp; &gt; 3 kg, <10 Stk.'));
    }

    /**
     * The filter is Joomla's own; the image the tests run in carries Joomla.
     */
    private function loadJoomlaFilter(): void
    {
        $libraries = '/var/www/html/libraries';

        if (!is_file($libraries . '/vendor/autoload.php'))
        {
            $this->markTestSkipped('No Joomla around');
        }

        require_once $libraries . '/vendor/autoload.php';
        require_once $libraries . '/src/Filter/InputFilter.php';
    }
}
