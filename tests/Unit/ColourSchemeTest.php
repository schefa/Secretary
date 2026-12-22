<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\HTML\Layout;

if (!defined('SECRETARY_ADMIN_PATH'))
{
    define('SECRETARY_ADMIN_PATH', dirname(__DIR__, 2) . '/com_secretary/admin');
}

require_once SECRETARY_ADMIN_PATH . '/application/html/layout.php';

/**
 * The colour scheme of the pages. Up to 4.6 it was one of four; the red and
 * the blue one are gone, and a site that chose one keeps its dark sidebar.
 */
final class ColourSchemeTest extends TestCase
{
    public function testTheRemovedSchemesBecomeTheDarkOne()
    {
        foreach (['red', 'blue', 'black'] as $stored)
        {
            $this->assertSame('black', Layout::templateColor($stored), $stored);
        }
    }

    public function testEveryOtherValueIsTheLightOne()
    {
        // The value names a stylesheet: none but the two is ever loaded
        foreach (['white', null, '', 'green', 'Black', '../../../secret'] as $stored)
        {
            $this->assertSame('white', Layout::templateColor($stored), var_export($stored, true));
        }
    }
}
