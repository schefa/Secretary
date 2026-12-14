<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

 
class SecretaryViewDocument extends \Joomla\CMS\MVC\View\HtmlView
{
	protected $item;
	
	/**
	 * Method to display the View
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\View\HtmlView::display()
	 */
	public function display($tpl = 'pdf')
	{
		$this->item	= $this->get('Item');

		// A missing record (deleted, or a stale link).
		if (empty($this->item))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
		}

		// Permission
		if (!\Secretary\Helpers\Access::documentExportAllowed($this->item, $this->_layout))
		{
		    throw new Exception( \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}
		
		// Check for errors.
		if (count(($errors = $this->get('Errors')) ?? []))
		{
		    throw new Exception( implode("\n", $errors), 404);
		}
		
		
		\Secretary\Helpers\Documents::pdf($this->item);

		\Secretary\Joomla::getApplication()->close();
	}
	
}
 