<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Secretary\Helpers\Locations;
use Secretary\Helpers\Subjects;

/**
 * How addresses are looked up on the map and how a user's name becomes a
 * contact's. Typed as one text, "Street, New York" put a contact in South
 * Carolina: Nominatim is asked for each part in its field, the country
 * included, and once more without the street.
 */
final class AddressLookupTest extends TestCase
{
    public function testEveryPartIsSearchedInItsFieldThenWithoutTheStreet()
    {
        $this->assertSame(
            [
                ['street' => 'Rathausmarkt 1', 'postalcode' => '20095', 'city' => 'Hamburg', 'country' => 'Deutschland'],
                ['postalcode' => '20095', 'city' => 'Hamburg', 'country' => 'Deutschland'],
            ],
            Locations::openStreetMapSearches(['street' => 'Rathausmarkt 1', 'zip' => '20095', 'location' => 'Hamburg', 'country' => 'Deutschland'])
        );
    }

    public function testEmptyPartsAreLeftOut()
    {
        $this->assertSame(
            [['street' => 'Street', 'city' => 'New York'], ['city' => 'New York']],
            Locations::openStreetMapSearches(['street' => 'Street', 'zip' => '', 'location' => 'New York', 'country' => null])
        );
    }

    public function testWithoutAStreetThereIsOneSearch()
    {
        $this->assertSame(
            [['city' => 'Miami', 'country' => 'USA']],
            Locations::openStreetMapSearches(['street' => '', 'zip' => '', 'location' => 'Miami', 'country' => 'USA'])
        );
    }

    public function testAStreetAloneIsNotDroppedToNothing()
    {
        $this->assertSame([['street' => 'Street']], Locations::openStreetMapSearches(['street' => 'Street']));
    }

    public function testNoAddressNoSearch()
    {
        $this->assertSame([], Locations::openStreetMapSearches(['street' => '', 'zip' => '', 'location' => '', 'country' => '']));
    }

    public static function names(): array
    {
        return [
            'first and last name' => ['Fjodor Schäfer', ['Fjodor', 'Schäfer']],
            'two first names'     => ['Claude List Test', ['Claude List', 'Test']],
            'one word'            => ['Administrator', ['', 'Administrator']],
            'extra spaces'        => ["  Co \t Worker ", ['Co', 'Worker']],
            // The old split removed the last name from the whole text
            'last name inside'    => ['Anna Annaberg Anna', ['Anna Annaberg', 'Anna']],
            'empty'               => ['', ['', '']],
        ];
    }

    #[DataProvider('names')]
    public function testTheLastWordIsTheLastName(string $name, array $expected)
    {
        $this->assertSame($expected, Subjects::splitName($name));
    }
}
