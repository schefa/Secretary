<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */


defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::loadFieldClass('list');

class JFormFieldTemplates extends \Joomla\CMS\Form\Field\ListField
{

	protected $type = 'templates';

	/**
	 * Templates per section filter, see getOptions().
	 *
	 * @var array
	 */
	protected static $_items = array();

	/**
	 * Templates are shared by all businesses (like locations): every one is
	 * offered, whichever business is active.
	 *
	 * @param   string[]  $only  Sections whose templates to offer; all if empty
	 *
	 * @return  object[]  Options
	 */
	public function getOptions($only = array())
	{

		$html = array();
		$extension = $this->element ? (string) $this->element['extension'] : '';
		$key = $extension . '|' . implode(',', (array) $only);

		// One list per filter: the category form asks for the e-mail
		// templates of every section and then for the templates of its own.
		if (!isset(self::$_items[$key]))
		{
			self::$_items[$key] = array();

			$db = \Secretary\Database::getDBO();
			$query = $db->getQuery(true)
				->select($db->quoteName(array('id', 'title', 'language')))
				->from($db->quoteName('#__secretary_templates'))
				->order('id ASC');

			if (!empty($only))
			{
				$query->where($db->quoteName('extension') . ' IN (' . implode(',', array_map(array($db, 'quote'), (array) $only)) . ')');
			}

			if ($extension !== '')
			{
				$query->where($db->quoteName('extension') . '=' . $db->quote($extension));
			}

            try
			{
				$db->setQuery($query);
				self::$_items[$key] = $db->loadObjectList();
			}
            catch (Exception $e)
			{
				echo $e->getMessage();
			}
		}

		$items = self::$_items[$key];

		$html[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', 0, \Joomla\CMS\Language\Text::_("COM_SECRETARY_NONE"));
		
        foreach ($items as $message)
		{
			$html[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $message->id, \Secretary\Helpers\Templates::optionTitle($message));
		}

		return $html;
	}

	public function getList($default, $name = 'jform[fields][template]', $class = "", $only = array())
	{
		$html = $this->getOptions($only);
		$result = '<select name="' . $name . '" class="form-control inputbox ' . $class . '">' . \Joomla\CMS\HTML\HTMLHelper::_('select.options', $html, 'value', 'text', $default) . '</select>';
		
        return $result;
	}
}