<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\HTML;

defined('_JEXEC') or die;

require_once SECRETARY_ADMIN_PATH . '/application/HTML.php';

class Datafields
{

	public static function item()
	{
		return '
<div class="field-item" style="display:none;">
	<span class="field-item-key">##hard##</span>
	<div class="field-item-title secretary-tooltip">
        <span class="tooltip-toggle">##description##</span>
		<input id="jform_fields_##counter##_id" type="hidden" class="secretary-input" name="jform[fields][##counter##][id]" value="##id##" />
		<input id="jform_fields_##counter##_hard" type="hidden" class="secretary-input" name="jform[fields][##counter##][hard]" value="##hard##" />
		<input id="jform_fields_##counter##_title" type="text" value="##title##" class="secretary-input" name="jform[fields][##counter##][title]" placeholder="' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELD_KEY') . '" />
    </div>
	<div class="field-item-values">##values##</div>
    <div class="secretary-btn field-remove"><i class="fa fa-remove"></i></div>
</div>';
	}

	/**
	 * The data fields of a record on its detail page
	 *
	 * @param   string|array|null  $fields  As the record stores them; the
	 *                                      models give an empty array for none
	 *
	 * @return  string  HTML
	 */
	public static function values($fields)
	{
		$html = '';
		$fields = empty($fields) ? array() : (array) json_decode($fields, true);

		foreach ($fields as $field)
		{
			// Settings are stored among the fields: a plain value by its name
			if (!is_array($field) || !isset($field[1], $field[2]))
			{
				continue;
			}

			$html .= '
<div class="secretary-field">
	<div class="secretary-field-label"><label>' . \Secretary\Utilities\Text::html(\Joomla\CMS\Language\Text::_($field[1])) . '</label></div>
	<div class="secretary-field-control">' . \Secretary\Helpers\Items::fieldValue($field) . '</div>
</div>';
		}

		return $html;
	}

	public static function listOptions($extension, $unsets = array())
	{
		// Liste aller Standard Datenfelder
		$allFields		= \Secretary\Helpers\Items::getFields($extension, $unsets);
		$fieldOptions	= array();

		foreach ($allFields as $field)
		{
			$fieldOptions[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $field->id, \Joomla\CMS\Language\Text::_($field->title));
		}

		if (is_array($extension))
		{
			$extension = implode(",", $extension);
		}

		$html = '<div class="select-arrow"><select id="getfields" class="secretary-input" data-ext="' . $extension . '">';
		$html .= \Joomla\CMS\HTML\HTMLHelper::_('select.options', $fieldOptions, 'value', 'text');
		$html .= '</select></div>';

		return $html;
	}
}
