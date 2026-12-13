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
 */
class Form extends FormController
{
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
