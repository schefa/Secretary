<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */


defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::loadFieldClass('list');

/**
 * The template a template is a translation of (column translation_of).
 */
class JFormFieldTemplateoriginals extends \Joomla\CMS\Form\Field\ListField
{

	protected $type = 'templateoriginals';

	/**
	 * The other templates of the form's section that are no translation
	 * themselves. Only "none" for a template that has translations: it is
	 * their original (see SecretaryTableTemplate::check()).
	 *
	 * @return  object[]  Options
	 */
	protected function getOptions()
	{
		$options = array(\Joomla\CMS\HTML\HTMLHelper::_('select.option', 0, \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE')));
		$id = (int) $this->form->getValue('id');
		$db = \Secretary\Database::getDBO();

		if ($id > 0 && \Secretary\Helpers\Templates::hasTranslations($id))
		{
			return $options;
		}

		$query = $db->getQuery(true)
			->select($db->quoteName(array('id', 'title', 'language')))
			->from($db->quoteName('#__secretary_templates'))
			->where($db->quoteName('translation_of') . ' = 0')
			->where($db->quoteName('id') . ' <> ' . $id)
			->where($db->quoteName('extension') . ' = ' . $db->quote((string) $this->form->getValue('extension')))
			->order($db->quoteName('id') . ' ASC');

		foreach ($db->setQuery($query)->loadObjectList() as $template)
		{
			$options[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $template->id, \Secretary\Helpers\Templates::optionTitle($template));
		}

		return $options;
	}
}
