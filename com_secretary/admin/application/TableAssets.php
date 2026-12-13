<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

defined('_JEXEC') or die;

use Joomla\CMS\Table\Asset;

/**
 * For the tables that track assets.
 *
 * When the insert of a new row fails, Joomla's Table::store() still files the
 * row's asset, under id 0 (com_secretary.subject.0), and leaves it behind.
 */
trait TableAssets
{
	/**
	 * Removes the asset of a new row that could not be inserted.
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\Table\Table::store()
	 */
	public function store($updateNulls = false)
	{
		$new = !$this->hasPrimaryKey();
		$stored = parent::store($updateNulls);

		if (!$stored && $new && $this->_trackAssets && !$this->hasPrimaryKey())
		{
			$asset = new Asset($this->_db, $this->getDispatcher());

			if ($asset->loadByName($this->_getAssetName()))
			{
				$asset->delete();
			}
		}

		return $stored;
	}
}
