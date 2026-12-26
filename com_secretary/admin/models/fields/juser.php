<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */


defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::loadFieldClass('list');

class JFormFieldJuser extends \Joomla\CMS\Form\Field\ListField
{

	protected $type = 'juser';

	protected function getInput()
	{

		\Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager()
			->useScript('joomla.dialog-autocreate');

		\Joomla\CMS\Factory::getLanguage()->load('com_secretary', JPATH_ADMINISTRATOR);

		// The active contact id field.
		if (0 == (int) $this->value)
		{
			$value = '';
		}
        else
		{
			$value = (int) $this->value;
		}

		// Get the title of the linked chart
		if ((int) $this->value > 0)
		{
			$db = \Secretary\Database::getDBO();
			$query = $db->getQuery(true)
				->select($db->qn('name'))
				->from($db->qn('#__users'))
				->where($db->qn('id') . '=' . (int) $this->value);
			$db->setQuery($query);

			try
			{
				$title = $db->loadResult();
			}
            catch (RuntimeException $e)
			{
				\Joomla\CMS\Factory::getApplication()->enqueueMessage($e->getMessage(), 'warning');
			}
		}

		if (empty($title))
		{
			$title = \Joomla\CMS\Language\Text::_('COM_SECRETARY_SELECT_A_USER');
		}

		$title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

		// Shown, not chosen: the form sends no user
		if ($this->readonly || $this->disabled)
		{
			return '<input type="text" id="' . $this->id . '" class="secretary-input" value="' . $title . '" disabled="disabled" />';
		}

		// The dialog's list and the clear button call this with the user, or without one
		\Joomla\CMS\Factory::getDocument()->addScriptDeclaration('
	function jSelectJUser(name, username, id) {
		document.getElementById("subject_name").value = name;
		document.getElementById("subject_id").value = id;
		document.getElementById("' . $this->id . '_clear").hidden = !id;
		if (Joomla.Modal.getCurrent()) { Joomla.Modal.getCurrent().close(); }
	}');

		$link = 'index.php?option=com_secretary&amp;view=subjects&amp;layout=modaljusers&amp;tmpl=component&amp;' . \Joomla\CMS\Session\Session::getFormToken() . '=1';

		if (isset($this->element['language']))
		{
			$link .= '&amp;forcedLanguage=' . $this->element['language'];
		}

		if (isset($this->element['email']))
		{
			$link .= '&amp;email=1';
		}

		$dialog = \Joomla\CMS\Language\Text::_('COM_SECRETARY_CHANGE_USER');

		$html = array();
		$html[] = '<div class="secretary-user-picker">';
		$html[] = '<input type="text" id="subject_name" class="secretary-input" value="' . $title . '" disabled="disabled" />';
		$html[] = '<input type="hidden" id="subject_id"' . ($this->required ? ' class="required"' : '') . ' name="' . $this->name . '" value="' . $value . '" />';
		$html[] = '<a class="secretary-btn" href="' . $link . '" data-joomla-dialog="'
			. htmlspecialchars(json_encode(array('popupType' => 'iframe', 'textHeader' => $dialog, 'src' => html_entity_decode($link))), ENT_QUOTES, 'UTF-8') . '">'
			. \Joomla\CMS\Language\Text::_('COM_SECRETARY_SELECT') . '</a>';
		$html[] = '<button type="button" id="' . $this->id . '_clear" class="secretary-btn"' . ($value ? '' : ' hidden')
			. ' onclick="jSelectJUser(\'\', \'\', \'\')"><span class="fa fa-remove" aria-hidden="true"></span> '
			. \Joomla\CMS\Language\Text::_('COM_SECRETARY_CLEAR') . '</button>';
		$html[] = '</div>';

		return implode("\n", $html);
	}
}
