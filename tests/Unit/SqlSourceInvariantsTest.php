<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;

/**
 * Two patterns let request values into SQL unchecked across the component -
 * the checkin SQL injection among them - while looking like they did not:
 *
 * - ArrayHelper::toInteger($ids) as a statement. It cleaned its argument by
 *   reference in Joomla 3; since Joomla 4 it returns a new array and the
 *   call does nothing.
 * - $db->escape($value) outside quotes. escape() only makes a value safe
 *   inside a quoted string literal; after "id = " it lets "1 OR ..." through.
 *   Numbers are cast, everything else goes through quote().
 *
 * Both are found by reading the source, so this test does just that.
 */
final class SqlSourceInvariantsTest extends TestCase
{
    private const DISCARDED_TO_INTEGER = '/^\s*\\\\?(Joomla\\\\Utilities\\\\)?ArrayHelper::toInteger\(/';

    private const UNQUOTED_ESCAPE = '/[=(,<>+\-]\s*["\']\s*\.\s*\$[\w>\-]+->escape\(/';

    public function testNoToIntegerCallDiscardsItsResult()
    {
        $this->assertSame([], $this->find(self::DISCARDED_TO_INTEGER));
    }

    public function testNoEscapedValueStandsOutsideQuotes()
    {
        $this->assertSame([], $this->find(self::UNQUOTED_ESCAPE));
    }

    public function testThePatternsStillCatchWhatTheyAreFor()
    {
        $this->assertMatchesRegularExpression(self::DISCARDED_TO_INTEGER, "\t\t\\Joomla\\Utilities\\ArrayHelper::toInteger(\$pks);");
        $this->assertDoesNotMatchRegularExpression(self::DISCARDED_TO_INTEGER, "\t\t\$pks = ArrayHelper::toInteger(\$pks);");

        $this->assertMatchesRegularExpression(self::UNQUOTED_ESCAPE, "->where(\$db->qn('id') . ' = ' . \$db->escape(\$pks[\$x]));");
        $this->assertMatchesRegularExpression(self::UNQUOTED_ESCAPE, "->where(\"id=\" . \$db->escape(\$id));");
        $this->assertDoesNotMatchRegularExpression(self::UNQUOTED_ESCAPE, "\$db->quote('%' . \$db->escape(\$search, true) . '%')");
        $this->assertDoesNotMatchRegularExpression(self::UNQUOTED_ESCAPE, "\"WHERE a = '\" . \$db->escape(\$value) . \"'\"");
    }

    /**
     * @return string[] "path:line" of every line of the component matching the pattern
     */
    private function find(string $pattern): array
    {
        $root  = realpath(__DIR__ . '/../../com_secretary');
        $found = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file)
        {
            if ($file->getExtension() !== 'php')
            {
                continue;
            }

            foreach (file($file->getPathname()) as $number => $line)
            {
                if (preg_match($pattern, $line))
                {
                    $found[] = substr($file->getPathname(), strlen($root) + 1) . ':' . ($number + 1);
                }
            }
        }

        sort($found);

        return $found;
    }
}
