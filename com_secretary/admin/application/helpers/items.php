<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

use stdClass;

defined('_JEXEC') or die;

class Items
{

	protected static $_reqFields = array();

	public static $allowedHTML = "<p><strong><b><i><u><a><s><big><small><ul><li><ol><blockquote><h1><h2><h3><div><img><h4><h5><h6><sub><sup><mark><br><table><thead><tbody><tr><td><hr><pre>";

	/**
	 * Method to get a field
	 * 
	 * @param number $id
	 * @param string $extension
	 * @param string $default
	 * @param string $counter
	 * @return \stdClass|boolean
	 */
	public static function getField($id = 1, $extension = 'documents', $default = '', $counter = "##counter##")
	{
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		$query->select('*')
			->from($db->qn('#__secretary_fields'))
			->where($db->qn('id') . '=' . (int) $id)
			->where('( (' . $db->qn('extension') . '=' . $db->quote($extension) . ' OR extension = ' . $db->quote("folders") . ') OR ' . $db->qn('extension') . '=' . $db->quote("system") . ')')
			->order('id');
		$db->setQuery($query);
		$field = $db->loadObject();

		if (!empty($field))
		{
			$standard = (strlen($default) > 0) ? $default : $field->standard;

			// Do Data Field
			$return = new stdClass;
			$return->id = $field->id;
			$return->hard = $field->hard;
			$return->type = $field->type;
			$return->title = \Secretary\Utilities::cleaner(\Joomla\CMS\Language\Text::_($field->title), true);

			$return->description = \Joomla\CMS\Language\Text::_(trim($field->description));
			$return->box = self::getValuesContent($field, $standard, $counter);

			if (!is_object($return))
			{
				die;
			}

			return $return;
		}
		
        return false;
	}

	/**
	 * Method to get the specific values content to display
	 * Each field has its datatype 
	 * 
	 * @param object $object
	 * @param string $standard
	 * @param string $counter
	 * @return string
	 */
	public static function getValuesContent($object, $standard = NULL, $counter = "##counter##")
	{

		$name = "jform[fields][" . $counter . "][values]";
		$placeholder = '';

		// The value as the user typed it: getField() has decoded it
		$escape = function ($value) {
			return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
		};
		$html = '';
		$options = array();

		$types = array('color', 'date', 'list', 'number', 'text', 'textarea', 'url', 'sql', 'search', 'html');
		
        if (!in_array($object->type, $types))
		{
			return $html;
		}
		
        switch ($object->type)
		{
			case 'list':
				if ($fieldvalues = json_decode($object->values, true))
				{
					foreach ($fieldvalues as $key => $val)
					{
						$options[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $key, \Joomla\CMS\Language\Text::_($val));
					}
				}
				$html = \Joomla\CMS\HTML\HTMLHelper::_('select.genericlist', $options, $name, '', 'value', 'text', \Secretary\Utilities::cleaner($standard));
				break;
			case 'sql':
				$canManage = \Secretary\Joomla::getUser()->authorise('core.admin');
				
                if ($canManage == 1)
				{
					$db = \Secretary\Database::getDBO();
					$db->setQuery($object->values);
					$items = $db->loadObjectlist();

					if (empty($items))
					{
						$options = array(0 => \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE'));
                    }
                    else
					{
                        foreach ($items as $item)
						{
							$options[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $item->id, \Joomla\CMS\Language\Text::_($item->title));
                        }
                    }

					$html = \Joomla\CMS\HTML\HTMLHelper::_('select.genericlist', $options, $name, '', 'value', 'text', \Secretary\Utilities::cleaner($standard));
				}
				break;
			case 'search':
				// The value is the number of a record
				$table = $object->values;
				$standard = (int) $standard;
				
                if ($standard > 0)
				{
					$searchValue = \Joomla\CMS\Language\Text::_('COM_SECRETARY_' . $table);
					$title = self::searchedTitle($table, $standard);
					$html = '<input class="search-' . $table . '" type="text" value="' . $escape(\Secretary\Utilities::cleaner($title, true)) . '" placeholder="' . \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_SEARCH_THIS', $searchValue) . '" />';
				}
                else
				{
					$html = '<input class="search-' . $table . '" type="text" value="" />';
				}
				$html .= '<input type="hidden" value="' . $standard . '" name="' . $name . '" />';
				break;
			case 'textarea':
            case 'html':
				$html = '<textarea class="secretary-fields-textarea" name="' . $name . '">' . $escape($standard) . '</textarea>';
				break;
			case 'color':
				$html = '<input name="' . $name . '" type="' . $object->type . '" value="#' . $escape($standard) . '" />';
				break;
			case 'editor':
				$editor = \Joomla\CMS\Editor\Editor::getInstance('tinymce');
				$html = $editor->display($name, $standard, '550', '400', '60', '20', true);
				break;
			default:
				if ($object->type === 'text' && !is_numeric($counter))
				{
					$placeholder = ' placeholder="' . \Joomla\CMS\Language\Text::_('COM_SECRETARY_FIELD_VALUE') . '"';
				}
				$html = '<input name="' . $name . '" type="' . $object->type . '" value="' . \Secretary\Utilities::cleaner($standard) . '" ' . $placeholder . ' />';
				break;
		}

		return $html;
	}

	/**
	 * The name of a record another one refers to by its number (its status,
	 * category, business or place), for a detail page.
	 *
	 * @param   string   $table  Table of the record, without prefix
	 * @param   integer  $id     Its number, 0 for none
	 *
	 * @return  string  HTML; "None" without such a record
	 */
	public static function name($table, $id)
	{
		$title = ((int) $id > 0) ? \Secretary\Database::getQuery($table, (int) $id, 'id', 'title', 'loadResult') : '';

		return \Secretary\Utilities\Text::html(\Joomla\CMS\Language\Text::_($title ?: 'COM_SECRETARY_NONE'));
	}

	/**
	 * The value of a data field, for a detail page. Fields to choose from
	 * store the number of the choice: shown is its name, as in the form. The
	 * query of an own SQL field is not run for this, its number stays.
	 *
	 * @param   array  $field  Id, title, value and key, as saveFields() stores it
	 *
	 * @return  string  HTML
	 */
	public static function fieldValue(array $field)
	{
		$value = $field[2];
		$key = $field[3] ?? '';
		$none = \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE');

		switch ($key)
		{
			case 'template':
			case 'emailtemplate':
				$template = \Secretary\Database::getQuery('templates', (int) $value, 'id', 'title,language');

				return \Secretary\Utilities\Text::html($template ? Templates::optionTitle($template) : $none);
			case 'newsletter':
				return self::name('folders', $value);
			case 'pUsage':
				\Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH . '/models/fields');
				$options = \Joomla\CMS\Form\FormHelper::loadFieldType('productUsage', false)->getOptions();

				return \Secretary\Utilities\Text::html(array_column($options, 'text', 'value')[$value] ?? $none);
		}

		$definition = \Secretary\Database::getQuery('fields', (int) ($field[0] ?? 0));
		$type = $definition->type ?? $key;

		if ($type === 'list')
		{
			$options = json_decode($definition->values ?? '', true);
			$value = isset($options[$value]) ? \Joomla\CMS\Language\Text::_($options[$value]) : $value;
		}

		return ($type === 'html') ? \Secretary\Utilities\Text::formatted($value, false) : \Secretary\Utilities\Text::html($value);
	}

	/**
	 * The title of the record a search field's value names, for a user who
	 * may see that record (Access::canSee()); '' for any other. The value
	 * comes from the request.
	 *
	 * @param   string   $table  The field's table ('documents')
	 * @param   integer  $id     The record's number
	 *
	 * @return  string
	 */
	private static function searchedTitle($table, $id)
	{
		if (!in_array($table, \Secretary\Database::$secretary_tables, true) || empty(\Secretary\Application::getSingularSection($table)))
		{
			return '';
		}

		$record = \Secretary\Database::getQuery($table, (int) $id);

		if (empty($record) || !isset($record->title) || !\Secretary\Helpers\Access::canSee($table, $record))
		{
			return '';
		}

		return (string) $record->title;
	}

	/**
	 * Method to get an objectlist of all standard fields for an extension/view
	 * Usage: Selectbox in a view
	 *  
	 * @param string $extension
	 * @param array $excludes arraylist of types to exclude
	 * @return void|mixed[]
	 */
	public static function getFields($extension, $excludes = array())
	{
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		$query->select('*');
		$query->from($db->qn('#__secretary_fields'));
		$query->where(' ( (' . $db->qn('extension') . ' = ' . $db->quote($extension) . ' OR extension = ' . $db->quote("folders") . ') OR ' . $db->qn('extension') . '=' . $db->quote("system") . ')');

		if (!empty($excludes))
		{
			foreach ($excludes as $not)
			{
				$query->where($db->qn('hard') . ' != ' . $db->quote($not));
			}
		}
		$query->order('id');
		$db->setQuery($query);

		$result = $db->loadObjectList();
		
        return $result;
	}

	/**
	 * Method to get standard fields required for an extension/section
	 * 
	 * @param string $extension
	 * @return mixed
	 */
	public static function getRequiredFields($extension)
	{
		if (empty(self::$_reqFields[$extension]))
		{
			$db = \Secretary\Database::getDBO();
			$query = $db->getQuery(true);
			$query->select('id,hard,title,standard')
				->from($db->qn('#__secretary_fields'))
				->whereIn($db->qn('extension'), array($extension, 'system'), \Joomla\Database\ParameterType::STRING)
				->where($db->qn('required') . '=1')
				->order('id');
			$db->setQuery($query);
			self::$_reqFields[$extension] = $db->loadObjectList();
		}

		return self::$_reqFields[$extension];
	}

	/**
	 * Prepares data for saving
	 * 
	 * @param array $datas
	 * @return boolean|string
	 */
	public static function saveFields($datas = FALSE)
	{
		$fields = array();
		
        if (!$datas)
		{
			return FALSE;
		}

		foreach ($datas as $key => $field)
		{
			if (is_numeric($key))
			{
				$datafieldtype = \Secretary\Database::getQuery('fields', intval($field['id']), 'id', 'type', 'loadResult');

				if ($datafieldtype === 'html')
				{
					$values = strip_tags($field['values'], self::$allowedHTML);
				}
                else
				{
					$values = strip_tags($field['values']);
				}
				$fields[] = array((int) $field['id'], htmlentities($field['title']), htmlentities($values), htmlentities($field['hard']));
			}
            else
			{
				$fields[$key] = $field;
			}
		}

		return json_encode($fields, JSON_NUMERIC_CHECK);
	}


	public static function rebuildFieldsForDocument($datas = array())
	{
		$fields = array();
		
        if (empty($datas))
		{
			return array();
		}

		foreach ($datas as $key => $field)
		{
			if (is_numeric($key) && isset($field[0]))
			{
				$fields[] = array((int) $field[0], htmlentities(stripslashes($field[1])), htmlentities(stripslashes($field[2])), htmlentities(stripslashes($field[3])));
			}
            elseif (isset($field))
			{
				$fields[$key] = $field;
			}
		}
		
        return json_encode($fields, true);
	}

	/**
	 * Method to prepare data to display
	 * 
	 * @param array $data
	 * @return void|number[]|string[]|string
	 */
	public static function makeFieldsReadyForList(&$data)
	{
		// Return the same empty shape as the else branch below rather than null -
		// callers index straight into ['fields'] and ['count'].
		if (empty($data))
		{
			return array('count' => 0, 'fields' => '');
		}

		// Data Fields
		if ($fields = json_decode($data, true))
		{
			// Textarea line breaks bug with javascript
			foreach ($fields as $key => $field)
			{
				if (isset($fields[$key][1]) && isset($fields[$key][2]) && isset($fields[$key][3]))
				{
					if ($fields[$key][3] === 'textarea')
					{
						$fields[$key][2] = preg_replace("/\n/", "BREAK", $field[2]);
					}
					$fields[$key][1] = \Joomla\CMS\Language\Text::_(\Secretary\Utilities::cleaner($fields[$key][1], true));
					$fields[$key][2] = \Secretary\Utilities::cleaner($fields[$key][2], true);
					$fields[$key][3] = \Secretary\Utilities::cleaner($fields[$key][3], true);
				}
			}
			$result['count'] = count($fields ?? []);
			$result['fields'] = json_encode($fields, true);
		}
        else
		{
			$result = array('count' => 0, 'fields' => '');
		}
		
        return $result;
	}
}