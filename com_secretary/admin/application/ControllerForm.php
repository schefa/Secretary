<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

/**
 * Base of Secretary's edit controllers.
 *
 * FormController's own access checks ask the component, past any rule set on
 * Secretary's sections. Here they ask the controller's section (its context:
 * document, subject, ...) and, for editing, the record.
 */
class Form extends FormController
{
	/**
	 * Create on the section.
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\FormController::allowAdd()
	 */
	protected function allowAdd($data = array())
	{
		$section = \Secretary\Application::getSingularSection($this->context);

		return !empty($section) && \Secretary\Joomla::getUser()->authorise('core.create', 'com_secretary.' . $section);
	}

	/**
	 * Edit on the record, or Edit Own on a record of the user's; see
	 * \Secretary\Helpers\Access::allowEdit().
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\FormController::allowEdit()
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$section = \Secretary\Application::getSingularSection($this->context);

		return !empty($section) && \Secretary\Helpers\Access::allowEdit($section, $data, $key);
	}

	/**
	 * After a failed save, the edit form shows what was typed.
	 *
	 * Joomla keeps the filtered data of a failed save for the form, which the
	 * cleaner filter has HTML-encoded; see \Secretary\Utilities::restoreTyped().
	 * After a failed validation it keeps what was typed, so does this.
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\FormController::save()
	 */
	public function save($key = null, $urlVar = null)
	{
		$saved = parent::save($key, $urlVar);

		if (!$saved)
		{
			$context = $this->option . '.edit.' . $this->context . '.data';
			$kept = $this->app->getUserState($context);

			if (is_array($kept))
			{
				$typed = $this->input->post->get('jform', array(), 'array');
				$this->app->setUserState($context, \Secretary\Utilities::restoreTyped($kept, $typed));
			}
		}

		return $saved;
	}
}
