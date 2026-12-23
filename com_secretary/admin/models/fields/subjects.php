<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */


defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::loadFieldClass('list');

class JFormFieldSubjects extends \Joomla\CMS\Form\Field\ListField
{

	protected $type = 'subjects';

	public function getOptions()
	{
		$html = array();

		$user = \Secretary\Joomla::getUser();
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);

		$query->select("id,CONCAT( lastname ,', ', firstname, ' aus ', location, ' (', street, ')') AS username")
			->from($db->qn('#__secretary_subjects'))
			->order('lastname ASC');

		$db->setQuery($query);
		$items = $db->loadObjectList();

		foreach ($items as $subject)
		{
			if (
				$user->authorise('core.show', 'com_secretary.subject.' . $subject->id)
				|| $user->authorise('core.show.other', 'com_secretary.subject.' . $subject->id)
			)
			{
				$html[] = \Joomla\CMS\HTML\HTMLHelper::_('select.option', $subject->id, $subject->username);
			}
		}

		return $html;
	}
}
