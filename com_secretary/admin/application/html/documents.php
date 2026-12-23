<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\HTML;

defined('_JEXEC') or die;

require_once SECRETARY_ADMIN_PATH . '/application/HTML.php';

class Documents
{
    /**
     * Method to get a summary of documents depending on their status
     *
     * @param array $data
     * @param int $totalData
     * @param string|null $filter The status the list is filtered by ('' for
     *                            none): each status is then a button that
     *                            sets that filter or, clicked again, removes
     *                            it (see secretary.js). Null: no filter here
     * @return string HTML
     */
    public static function summary($data, $totalData, $filter = null)
    {

        $sum = array();
        $html = array();
        $filtered = isset($filter) && (string) $filter !== '';

        for ($i = 0; $i < $totalData; $i++)
		{
            $currentCurrency = $data[$i]->currency;
            $nextCurrency = (isset($data[$i + 1]->currency)) ? $data[$i + 1]->currency : 0;

            if (!isset($sum[$currentCurrency]))
            {
            	$sum[$currentCurrency] = array();
            }
            $sum[$currentCurrency][] = $data[$i]->total;

            // Stored HTML-encoded (see the status form's filter)
            $label  = \Joomla\CMS\Language\Text::_($data[$i]->status_title) . ': ';
            $amount = \Secretary\Utilities\Number::getNumberFormat($data[$i]->total, $data[$i]->currencySymbol);
            $class  = 'brutto-' . $data[$i]->class;

            if (isset($filter))
            {
                $active = $filtered && (string) $data[$i]->state === (string) $filter;
                $title  = \Joomla\CMS\Language\Text::_($active ? 'COM_SECRETARY_STATISTICS_FILTER_REMOVE' : 'COM_SECRETARY_STATISTICS_FILTER');

                $html[] = '<button type="button" class="documents-summary-filter' . ($active ? ' active' : '') . '"'
                    . ' data-state="' . (int) $data[$i]->state . '" aria-pressed="' . ($active ? 'true' : 'false') . '"'
                    . ' title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">'
                    . '<span>' . $label . '</span><span class="' . $class . '">' . $amount . '</span></button>';
            }
            else
            {
                $html[] = '<div class="secretary-split"><span>' . $label . '</span><span class="' . $class . '">' . $amount . '</span></div>';
            }

            if (($totalData - 1) == $i || $currentCurrency !== $nextCurrency)
			{
                if (count($sum[$currentCurrency] ?? []) > 1 && ($currentCurrency !==  $nextCurrency))
				{
                    $html[] = '<h4 class="secretary-text-end">';
                    $html[] = \Secretary\Utilities\Number::getNumberFormat(array_sum($sum[$currentCurrency]), $data[$i - 1]->currencySymbol);
                    $html[] = '</h4>';
                }

                if (($totalData - 1) !== $i)
                {
                    $html[] = '<div class="sidebar-split"></div>';
                }
            }
        }

        return implode('', $html);
    }
}
