<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;

/**
 * Texts are stored HTML-encoded, and cleaner($text, true) decodes them for a
 * form. Printed like that, markup in a name runs as a script: pages print them
 * through Utilities\Text::html() or Text::formatted(). Found by reading the
 * source of the views.
 */
final class OutputSourceInvariantsTest extends TestCase
{
    private const DECODED_OUTPUT = '/(?:echo|<\?=)\s+\\\\?(?:Secretary\\\\)?Utilities::cleaner\(/';

    public function testNoViewPrintsADecodedText()
    {
        $root  = realpath(__DIR__ . '/../../com_secretary');
        $found = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file)
        {
            if ($file->getExtension() === 'php' && preg_match(self::DECODED_OUTPUT, file_get_contents($file->getPathname())))
            {
                $found[] = substr($file->getPathname(), strlen($root) + 1);
            }
        }

        $this->assertSame([], $found);
    }

    public function testThePatternStillCatchesWhatItIsFor()
    {
        $this->assertMatchesRegularExpression(self::DECODED_OUTPUT, '<?php echo Secretary\Utilities::cleaner($item->title,true); ?>');
        $this->assertMatchesRegularExpression(self::DECODED_OUTPUT, '<?= \Secretary\Utilities::cleaner($item->title, true) ?>');
        $this->assertDoesNotMatchRegularExpression(self::DECODED_OUTPUT, '<?php echo \Secretary\Utilities\Text::html(\Secretary\Utilities::cleaner($item->title, true)); ?>');
    }
}
