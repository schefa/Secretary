<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Helpers\Locations;

/**
 * The map service of the settings. Without one, no address leaves the site:
 * a contact or location keeps the position it has as long as its address
 * stays the same.
 */
final class MapServiceTest extends TestCase
{
    public function testOnlyAChosenServiceIsUsed()
    {
        $this->assertSame(Locations::MAP_OPENSTREETMAP, Locations::providerOf('osm'));
        $this->assertSame(Locations::MAP_GOOGLE, Locations::providerOf('google'));

        foreach (['none', null, '', 'OSM', 'bing'] as $stored)
        {
            $this->assertSame(Locations::MAP_NONE, Locations::providerOf($stored), var_export($stored, true));
        }
    }

    public function testTheSameAddressKeepsItsPosition()
    {
        $stored = (object) ['street' => 'Way 1', 'zip' => '11111', 'location' => 'Alphatown', 'country' => null, 'lat' => '52.5163', 'lng' => '13.3777'];

        $this->assertSame(
            ['lat' => 52.5163, 'lng' => 13.3777],
            Locations::keptPosition(['street' => 'Way 1 ', 'zip' => '11111', 'location' => 'Alphatown', 'country' => ''], $stored)
        );
    }

    public function testASaveWithoutTheAddressKeepsThePosition()
    {
        $stored = (object) ['street' => 'Way 1', 'zip' => '11111', 'location' => 'Alphatown', 'lat' => 1.5, 'lng' => 2.5];

        $this->assertSame(['lat' => 1.5, 'lng' => 2.5], Locations::keptPosition(['lastname' => 'Changed'], $stored));
    }

    public function testAChangedAddressHasNoPosition()
    {
        $stored = (object) ['street' => 'Way 1', 'zip' => '11111', 'location' => 'Alphatown', 'country' => '', 'lat' => 1.5, 'lng' => 2.5];

        foreach (['street' => 'Way 2', 'zip' => '22222', 'location' => 'Betacity', 'country' => 'Deutschland'] as $part => $value)
        {
            $this->assertSame(
                ['lat' => 0.0, 'lng' => 0.0],
                Locations::keptPosition([$part => $value] + (array) $stored, $stored),
                $part
            );
        }
    }

    public function testANewRecordHasNoPosition()
    {
        $this->assertSame(['lat' => 0.0, 'lng' => 0.0], Locations::keptPosition(['location' => 'Alphatown'], null));
    }
}
