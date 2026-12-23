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
        $text = self::withoutScripts(self::decode($text));

        return $breaks ? nl2br($text) : $text;
    }

    /**
     * A template's HTML for a page or a PDF: its formatting is kept, its
     * scripts are removed. Takes the HTML as the templates are decoded for
     * it, and decodes nothing more: an entity it still holds stays text.
     *
     * @param   string|null  $html
     *
     * @return  string
     */
    public static function template($html)
    {
        return self::withoutScripts((string) $html);
    }

    /**
     * HTML without scripts, as the forms' "safehtml" filter stores it
     *
     * @param   string  $html
     *
     * @return  string
     */
    private static function withoutScripts($html)
    {
        // The filter drops the text behind a "<" that starts no tag ("< 5 kg")
        $html = preg_replace('/<(?![a-z\/!])/i', '&lt;', $html);

        return InputFilter::getInstance(array(), array(), InputFilter::ONLY_BLOCK_DEFINED_TAGS, InputFilter::ONLY_BLOCK_DEFINED_ATTRIBUTES)->clean($html, 'html');
    }

    /**
     * A text written as HTML, as the e-mail templates are, as plain text for a
     * textarea: a line break or the end of a paragraph starts a new line, a
     * link keeps its address, entities become their characters. A text with
     * no HTML tag in it is returned as it is, so a plain text stays the same
     * however often it passes through here, "<" and "&" included.
     *
     * @param   string|null  $text
     *
     * @return  string
     */
    public static function plain($text)
    {
        $text = str_replace(array("\r\n", "\r"), "\n", (string) $text);

        if (!preg_match('/<\/?(?:a|b|blockquote|br|div|em|font|h[1-6]|hr|i|li|ol|p|small|span|strong|table|tbody|td|th|thead|tr|u|ul)\b[^>]*>/i', $text))
        {
            return $text;
        }

        // In HTML, the line breaks of the source are spaces
        $text = preg_replace('/\s+/u', ' ', $text);
        $text = preg_replace('/<br\b[^>]*>/i', "\n", $text);
        $text = preg_replace('/<\/(?:blockquote|div|h[1-6]|ol|p|table|ul)>|<hr\b[^>]*>/i', "\n\n", $text);
        $text = preg_replace('/<\/(?:li|tr)>/i', "\n", $text);
        $text = preg_replace_callback(
            '/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*>(.*?)<\/a>/is',
            function ($link) {
                $address = html_entity_decode($link[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $label = trim(html_entity_decode(strip_tags($link[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if ($label === '' || $label === $address || 'mailto:' . $label === $address)
                {
                    return htmlspecialchars($label === '' ? $address : $label, ENT_QUOTES, 'UTF-8');
                }

                return htmlspecialchars($label . ' (' . $address . ')', ENT_QUOTES, 'UTF-8');
            },
            $text
        );
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        // No spaces around the line breaks, and at most one empty line
        $text = preg_replace('/ *\n */', "\n", $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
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
