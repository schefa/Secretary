<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Utilities;

use Joomla\CMS\Filter\InputFilter;

defined('_JEXEC') or die;

class Text
{
    /**
     * Make a string to only contain letters 
     */
    public static function onlyLetters($s, $additional = NULL)
    {
        return preg_replace("/[^a-zA-Z" . $additional . "]+/", "", $s);
    }

    /**
     * Make a string alphanumeric and remove all other characters
     */
    public static function alphanumeric($s)
    {
        if (is_array($s))
		{
            $s = implode('_', $s);
        }
        
        return preg_replace("/[^a-zA-Z0-9]+/", "", $s);
    }

    /**
     * Method to remove all tags 
     */
    public static function ripTags($string)
    {

        $string = strip_tags($string);

        // ----- remove HTML TAGs -----
        $string = preg_replace('/\<[^>]*\>/', ' ', $string);

        // ----- remove control characters -----
        $string = str_replace("\t", ' ', $string); // --- replace with space
        $string = str_replace(array("\n", "\r", "\r\n"), "<br />", $string);
        $string = str_replace("<br /><br />", "<br />", $string);

        // ----- remove multiple spaces -----
        $string = trim(preg_replace('/ {2,}/', ' ', $string));

        return $string;
    }

    public static function prepareTextarea($str, $input = true)
    {
        $str = \Secretary\Utilities::cleaner($str, true);
        
        if ($input)
        {
            $str = preg_replace('/\<br(\s*)?\/?\>/i', "\n", $str);
        }
        
        return $str;
    }

    /**
     * A name, a title or an address line for an HTML page: shown as it was
     * typed. A <br> typed into it stays a line break.
     *
     * Takes the text as stored (HTML-encoded, by older releases twice) and as
     * the models decode it for their forms.
     *
     * @param   string|null  $text
     * @param   boolean      $breaks  Show its line breaks too
     *
     * @return  string
     */
    public static function html($text, $breaks = true)
    {
        $text = htmlspecialchars(self::decode($text), ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/&lt;br\s*\/?&gt;/i', '<br />', $text);

        return $breaks ? nl2br($text) : $text;
    }

    /**
     * A note or description for an HTML page: it may hold HTML formatting,
     * which is kept without its scripts. Takes the text as html() does.
     *
     * @param   string|null  $text
     * @param   boolean      $breaks  Show its line breaks too
     *
     * @return  string
     */
    public static function formatted($text, $breaks = true)
    {
        // The filter drops the text behind a "<" that starts no tag ("< 5 kg")
        $text = preg_replace('/<(?![a-z\/!])/i', '&lt;', self::decode($text));
        $text = InputFilter::getInstance(array(), array(), InputFilter::ONLY_BLOCK_DEFINED_TAGS, InputFilter::ONLY_BLOCK_DEFINED_ATTRIBUTES)->clean($text, 'html');

        return $breaks ? nl2br($text) : $text;
    }

    /**
     * Undoes the HTML encoding of a stored text, however often it was encoded.
     *
     * @param   string|null  $text
     *
     * @return  string
     */
    private static function decode($text)
    {
        $decoded = (string) $text;

        do
        {
            $text    = $decoded;
            $decoded = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        }
        while ($decoded !== $text);

        return $text;
    }
}
