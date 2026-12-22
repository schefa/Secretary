<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Secretary\Helpers\Products;
use Secretary\Helpers\Subjects;

/**
 * The contacts and products lists label the columns one can choose for them
 * with a language key made of the column's name (COM_SECRETARY_ZIP,
 * COM_SECRETARY_PRODUCT_PRICECOST). Joomla shows a missing key as it is, so
 * the postcode column was headed "COM_SECRETARY_zip".
 */
final class ColumnLabelsTest extends TestCase
{
    public static function columnLabels(): array
    {
        $labels = [];

        foreach (array_keys(Subjects::$selectedColumns) as $column)
        {
            $labels["contacts: $column"] = ['COM_SECRETARY_' . strtoupper($column)];
        }

        foreach (array_keys(Products::$selectedColumns) as $column)
        {
            $labels["products: $column"] = ['COM_SECRETARY_PRODUCT_' . strtoupper($column)];
        }

        return $labels;
    }

    #[DataProvider('columnLabels')]
    public function testEveryLanguageLabelsTheColumn(string $key)
    {
        $files = glob(__DIR__ . '/../../com_secretary/admin/application/language/*/*.com_secretary.ini');
        $this->assertNotEmpty($files);

        foreach ($files as $file)
        {
            $labelled = preg_match('/^' . preg_quote($key, '/') . '="[^"]+"$/m', file_get_contents($file));
            $this->assertSame(1, $labelled, "$key is missing in " . basename($file));
        }
    }
}
