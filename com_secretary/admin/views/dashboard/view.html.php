<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

\Joomla\CMS\Form\FormHelper::addFieldPath(SECRETARY_ADMIN_PATH . '/models/fields');

class SecretaryViewDashboard extends \Joomla\CMS\MVC\View\HtmlView
{
	protected $pagination;
	protected $state;
	protected $activities;
	protected $canDo;

	/**
	 * This month's and this year's figures (see the model's getFigures()), or
	 * null for those who may not open the reports
	 *
	 * @var array|null
	 */
	protected $figures;

	/**
	 * The overdue invoices the user may see, or null where the list is not
	 * shown
	 *
	 * @var array|null
	 */
	protected $overdue;

	/**
	 * The events and tasks of the next days the user may see, or null where
	 * the list is not shown
	 *
	 * @var array|null
	 */
	protected $upcoming;

	/**
	 * Method to display the View
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\View\HtmlView::display()
	 */
	public function display($tpl = null)
	{

		$this->pagination	= $this->get('Pagination');
		$this->activities	= $this->get('Items');
		$this->state		= $this->get('State');
		$this->canDo		= \Secretary\Helpers\Access::getActions();
		$this->figures		= $this->get('Figures');
		$this->overdue		= $this->get('Overdue');
		$this->upcoming		= $this->get('Upcoming');

		// Check for errors.
		if (count(($errors = $this->get('Errors')) ?? []))
		{
			throw new Exception(implode("\n", $errors));
		}

		parent::display($tpl);
	}

	/**
	 * A stored text as text of the page. The forms store texts HTML-encoded,
	 * old releases stored them as typed: decoded first, either shows as
	 * typed, and its markup as text.
	 *
	 * @param   string  $value  The text as stored
	 *
	 * @return  string
	 */
	public function text($value)
	{
		return htmlspecialchars(html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
	}
}
