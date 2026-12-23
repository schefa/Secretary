<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$model = \Secretary\Model::create('document');
$histories = json_decode($this->item->history);

echo '<div>';
echo '<h3 class="title">'. \Joomla\CMS\Language\Text::_('COM_SECRETARY_HISTORY') .'</h3>';

if (!empty($histories))
{
    echo '<div class="secretary-responsive"><table class="secretary-table secretary-table-hover">';
    echo '<tr>';
    echo '<td>'.'</td>';
    echo '<td>'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT').'</td>';
    echo '<td>'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_QUANTITY').'</td>';
    echo '<td>'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_PRICE').'</td>';
    echo '<td>'.\Joomla\CMS\Language\Text::_('COM_SECRETARY_TOTAL').'</td>';
    echo '</tr>';
    
    foreach ($histories AS $key => $history)
    {
        foreach ($history AS $timestamp => $values)
        {
            $id = Secretary\Database::getQuery('documents', $timestamp,'createdEntry','id','loadResult');
            $document = $model->getItem($id); 
            echo '<tr>';
                echo '<td>'.'</td>';
                echo '<td>';
                echo $document->created .' / ';
            
            if (!is_null($document->category))
                {
                echo \Joomla\CMS\Language\Text::_($document->category->alias);
            }
                echo '</td>';
                echo '<td>'. $values[1] .'</td>';
                echo '<td>'. Secretary\Utilities\Number::getNumberFormat($values[2],$document->currencySymbol) .'</td>';
                echo '<td>'. Secretary\Utilities\Number::getNumberFormat($values[3],$document->currencySymbol) .'</td>';
            echo '</tr>';
        }
    }
    echo '</table></div>';
}

echo '</div>';
?>
    