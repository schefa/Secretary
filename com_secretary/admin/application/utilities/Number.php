<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Utilities;

defined('_JEXEC') or die;

class Number
{
    private static $_numberformat = array();

    /**
     * Formats a number into money, as HTML: the currency is a stored text,
     * and shows as text.
     *
     * @param   mixed        $value
     * @param   string|null  $currencySymbol  The currency's symbol or code, as stored
     *
     * @return  string
     */
    public static function getNumberFormat($value, $currencySymbol = NULL)
    {
        if (empty(self::$_numberformat['' . $value . '_' . $currencySymbol]))
		{
            $params = \Secretary\Application::parameters();
            $numberformat = $params->get('numberformat', 0);
            $currencyformat = (int) $params->get('currencyformat', 0);

            list($point, $thousands) = self::separators($numberformat);
            $result = number_format(floatval($value), 2, $point, $thousands);

            if (!is_null($currencySymbol))
			{
                $currency = Text::html($currencySymbol, false);

                switch ($currencyformat)
				{
                    default:
                    case 0:
                        $result = $result . ' ' . $currency;
                        break;
                    case 1:
                        $result = $result . $currency;
                        break;
                    case 2:
                        $result = $currency . ' ' . $result;
                        break;
                    case 3:
                        $result = $currency . $result;
                        break;
                }
            }

            self::$_numberformat['' . $value . '_' . $currencySymbol] = $result;
        }
        
        return self::$_numberformat['' . $value . '_' . $currencySymbol];
    }

    /**
     * The separators of the setting "numberformat": the decimal point, then
     * the thousands separator.
     *
     * @param   mixed  $numberformat  0: 1,234.56  1: 1234.56  2: 1.234,56  3: 1234,56
     *
     * @return  string[]
     */
    public static function separators($numberformat)
    {
        switch ((int) $numberformat)
        {
            case 1:
                return array('.', '');
            case 2:
                return array(',', '.');
            case 3:
                return array(',', '');
            default:
                return array('.', ',');
        }
    }

    /**
     * A quantity in the number format of the settings, with as many decimals
     * as it has, up to the four the columns store: 2, 1.5, 1,234.25.
     *
     * @param   mixed  $value
     * @param   mixed  $numberformat  The setting, read when not given
     *
     * @return  string
     */
    public static function getQuantityFormat($value, $numberformat = null)
    {
        if ($numberformat === null)
        {
            $numberformat = \Secretary\Application::parameters()->get('numberformat', 0);
        }

        list($point, $thousands) = self::separators($numberformat);
        $value    = round((float) $value, 4);
        $decimals = 0;

        while ($decimals < 4 && round($value, $decimals) != $value)
        {
            $decimals++;
        }

        $result = number_format($value, $decimals, $point, $thousands);

        // No "-0" for a negative rest that rounds away
        return $result === '-0' ? '0' : $result;
    }

    public static function transformAmount($value, $type = 'get', $currency = NULL, $null = NULL)
    {
        switch ($type)
		{
            default:
            case 'get':
                if ($value == 0)
				{
                    $result = 0;
                }
                else
				{
                    $result = number_format($value, 2, ',', '.');
                }
                break;
            case 'set':
                $result = number_format($value, 2, ',', '.');
                break;
        }
        
        if ($currency)
        {
            $result .= ' ' . $currency;
        }
        
        if (($value == 0) && isset($null))
		{
            $result = $null;
        }

        return $result;
    }

    /**
     * Method to translate the bytes into something more readable
     */
    public static function human_filesize($bytes, $decimals = 2)
    {
        $sz = 'BKMGTP';
        $factor = floor((strlen($bytes) - 1) / 3);
        
        return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . @$sz[$factor];
    }

    /**
     * Method to get the bytes of an input value
     */
    public static function getBytes($value)
    {
        if (empty($value))
        {
            return 0;
        }

        $value = trim($value);

        preg_match('#([0-9]+)[\s]*([a-z]+)#i', $value, $matches);

        $last = '';
        
        if (isset($matches[2]))
		{
            $last = $matches[2];
        }

        if (isset($matches[1]))
		{
            $value = (int) $matches[1];
        }

        switch (strtolower($last))
		{
            case 'g':
            case 'gb':
                $value *= 1024;
            case 'm':
            case 'mb':
                $value *= 1024;
            case 'k':
            case 'kb':
                $value *= 1024;
        }

        return (int) $value;
    }
}
