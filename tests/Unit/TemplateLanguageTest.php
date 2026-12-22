<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

use PHPUnit\Framework\TestCase;
use Secretary\Helpers\Templates;

/**
 * Which of a template and its translations a new record takes when its
 * category names the template: the one in the language of the user.
 */
final class TemplateLanguageTest extends TestCase
{
    // The invoice that comes with Secretary in German, and its translations
    private const INVOICE = [1 => 'de-DE', 10 => 'en-GB'];

    public function testTheTranslationInTheUsersLanguage()
    {
        $this->assertSame(10, Templates::closestLanguage(self::INVOICE, 1, 'en-GB'));
        $this->assertSame(1, Templates::closestLanguage(self::INVOICE, 10, 'de-DE'));
    }

    public function testTheTemplateItselfWhenItIsInTheUsersLanguage()
    {
        $this->assertSame(1, Templates::closestLanguage(self::INVOICE, 1, 'de-DE'));
        $this->assertSame(10, Templates::closestLanguage(self::INVOICE, 10, 'en-GB'));
    }

    public function testTheTemplateItselfWithoutATranslationInTheUsersLanguage()
    {
        $this->assertSame(1, Templates::closestLanguage(self::INVOICE, 1, 'fr-FR'));
        $this->assertSame(10, Templates::closestLanguage(self::INVOICE, 10, 'fr-FR'));
        $this->assertSame(5, Templates::closestLanguage([5 => 'de-DE'], 5, 'en-GB'));
    }

    public function testTheSameLanguageOfAnotherRegion()
    {
        $this->assertSame(10, Templates::closestLanguage(self::INVOICE, 1, 'en-US'));
        // Its own region before another one, and the template itself before a
        // translation in another region of its language
        $this->assertSame(11, Templates::closestLanguage(self::INVOICE + [11 => 'en-US'], 1, 'en-US'));
        $this->assertSame(1, Templates::closestLanguage(self::INVOICE + [11 => 'de-AT'], 1, 'de-CH'));
    }

    public function testATemplateForAllLanguagesGivesWayOnlyToTheUsersLanguage()
    {
        $this->assertSame(2, Templates::closestLanguage([2 => '*', 12 => 'de-DE'], 2, 'en-GB'));
        $this->assertSame(12, Templates::closestLanguage([2 => '*', 12 => 'de-DE'], 2, 'de-DE'));
        // ... and is closer than another language
        $this->assertSame(2, Templates::closestLanguage([1 => 'de-DE', 2 => '*'], 1, 'en-GB'));
    }

    public function testTheFirstOfEquallyCloseTranslations()
    {
        $this->assertSame(10, Templates::closestLanguage([12 => 'en-GB', 1 => 'de-DE', 10 => 'en-GB'], 1, 'en-GB'));
    }

    public function testLanguageTagsInAnyCase()
    {
        $this->assertSame(10, Templates::closestLanguage(self::INVOICE, 1, 'EN-gb'));
    }
}
