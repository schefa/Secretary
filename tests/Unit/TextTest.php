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

    public function testAnHtmlMessageBecomesTextWithItsLineBreaks()
    {
        // An e-mail template as Secretary ships it, with the business's address
        $html = "Guten Tag Frau M&uuml;ller,<br><br>im Anhang erhalten Sie Ihre Rechnung.<br><br>Mit freundlichen Gr&uuml;&szlig;en<br><br>Anna<br>Weg 1<br />\n12345 Stadt";

        $this->assertSame("Guten Tag Frau Müller,\n\nim Anhang erhalten Sie Ihre Rechnung.\n\nMit freundlichen Grüßen\n\nAnna\nWeg 1\n12345 Stadt", Text::plain($html));
    }

    public function testParagraphsAndTheSourceLinesOfHtml()
    {
        $this->assertSame("Hallo,\n\nzwei Zeilen\nhier.\n\nEnde", Text::plain("<p>Hallo,</p>\n<p>zwei   Zeilen<br>\n   hier.</p><p></p><p>Ende</p>"));
        $this->assertSame("- eins\n- zwei", Text::plain('<ul><li>- eins</li><li>- zwei</li></ul>'));
    }

    public function testALinkKeepsItsAddress()
    {
        $this->assertSame('Hier (https://example.org/a?b=1&c=2)', Text::plain('<a href="https://example.org/a?b=1&amp;c=2">Hier</a><br>'));
        $this->assertSame('https://example.org', Text::plain('<a href="https://example.org">https://example.org</a><br>'));
        $this->assertSame('mail@example.org', Text::plain('<a href="mailto:mail@example.org">mail@example.org</a><br>'));
    }

    public function testAPlainTextStaysAsItIs()
    {
        foreach (["Preis < 5 kg & mehr\n\nDanke", "<Firma> &amp; Co.\r\nZeile", ''] as $text)
        {
            $plain = Text::plain($text);

            $this->assertSame(str_replace("\r\n", "\n", $text), $plain);
            $this->assertSame($plain, Text::plain($plain));
        }

        $this->assertSame('', Text::plain(null));
    }

    public function testTheTextOfAnHtmlMessageIsKeptWhateverItHolds()
    {
        $this->assertSame("Preis < 5 kg & <Firma>\nDanke", Text::plain('Preis &lt; 5 kg &amp; &lt;Firma&gt;<br>Danke'));
        $this->assertSame("Hallo\nTschüss", Text::plain("Hallo&nbsp;<br>&nbsp;Tsch&uuml;ss"));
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
