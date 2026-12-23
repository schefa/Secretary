<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;


defined('_JEXEC') or die;

class Utilities
{

    /**
     * Escape string before storing in database
     */
    public static function cleaner($str, $back = FALSE)
    {
        if ($str === null)
		{
            $str = '';
        }

        if ($back)
		{
            $str = stripslashes(html_entity_decode($str, ENT_QUOTES));
        }
        else
		{
            $str = addslashes(htmlentities($str, ENT_QUOTES));
        }
        
        return $str;
    }

    /**
     * The forms the database can hold a typed text in: encoded by cleaner(),
     * as the forms store it, and as typed, as old releases did. What looks a
     * text up has to look for both, or it misses every "Müller" of the other
     * form.
     *
     * @param   string  $text  The text as typed
     *
     * @return  string[]
     */
    public static function storedForms($text)
    {
        return array_values(array_unique(array(self::cleaner($text), (string) $text)));
    }

    /**
     * Puts back what was typed where only cleaner() changed it.
     *
     * After a failed save Joomla keeps the filtered data for the edit form, and
     * the cleaner filter has HTML-encoded it by then: the form showed
     * "M&uuml;ller", and saving it again stored "M&amp;uuml;ller". Every value
     * of $kept that is cleaner() of the typed value becomes the typed value
     * again; everything else stays as kept.
     *
     * @param array $kept  the data Joomla kept for the edit form
     * @param array $typed the posted form data
     *
     * @return array
     */
    public static function restoreTyped(array $kept, array $typed)
    {
        foreach ($kept as $name => $value)
        {
            if (!array_key_exists($name, $typed))
            {
                continue;
            }

            if (is_array($value) && is_array($typed[$name]))
            {
                $kept[$name] = self::restoreTyped($value, $typed[$name]);
            }
            elseif (is_string($value) && is_string($typed[$name]) && $value === self::cleaner($typed[$name]))
            {
                $kept[$name] = $typed[$name];
            }
        }

        return $kept;
    }

    /**
     * Get the gender by a shortcut
     */
    public static function getGender($genderkey = false)
    {
        \Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH . '/models/fields');
        $gender = \Joomla\CMS\Form\FormHelper::loadFieldType('gender', false)->getOptions($genderkey);
        
        return trim($gender);
    }
}