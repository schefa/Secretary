<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

defined('_JEXEC') or die;

/**
 * For the tables of times and tasks, which SecretaryModelTime::save() prepares
 * alike. Tasks once lacked prepareStore(), and saving one was a fatal error.
 */
trait TableDates
{
	/**
	 * Prepares data before saving it
	 *
	 * @param array $data
	 */
	public function prepareStore(&$data)
	{
		// startDate/endDate are optional; an empty string is not a valid datetime for MySQL.
		if (empty($data['startDate']))
		{
			$data['startDate'] = null;
		}

		if (empty($data['endDate']))
		{
			$data['endDate'] = null;
		}
	}
}
