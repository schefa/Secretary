<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Secretary\Utilities\Number;

/**
 * Quantities in the number format of the settings, as the products list
 * shows them beside its amounts: it showed "1,00" beside "500.00 €", and the
 * stock as PHP printed the difference.
 */
final class QuantityFormatTest extends TestCase
{
    public static function quantities(): array
    {
        return [
            'whole'                    => [2, 0, '2'],
            'decimals it has'          => [1.5, 0, '1.5'],
            'thousands'                => [1234.25, 0, '1,234.25'],
            'without separator'        => [1234.25, 1, '1234.25'],
            'German'                   => [1234.25, 2, '1.234,25'],
            'German without separator' => [1234.25, 3, '1234,25'],
            'negative'                 => [-1, 2, '-1'],
            'as the columns store it'  => ['3.5000', 0, '3.5'],
            'four decimals at most'    => [1.23456, 0, '1.2346'],
            'a float rest'             => [0.1 + 0.2, 0, '0.3'],
            'no minus zero'            => [-0.00001, 0, '0'],
            'unset'                    => [null, 0, '0'],
        ];
    }

    #[DataProvider('quantities')]
    public function testAQuantityHasTheSeparatorsOfTheSettingAndItsOwnDecimals($value, int $format, string $expected)
    {
        $this->assertSame($expected, Number::getQuantityFormat($value, $format));
    }

    public function testAnUnknownSettingIsTheDefault()
    {
        $this->assertSame(Number::separators(0), Number::separators(9));
    }
}
