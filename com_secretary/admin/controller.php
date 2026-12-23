<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;

class SecretaryController extends BaseController
{
	/**
	 * Main entry point
	 * 
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\BaseController::display()
	 */
	public function display($cachable = false, $urlparams = false)
	{
		// Layouts and formats that are the whole answer, without the sidebar and
		// footer around them: popups, fragments and files (a PDF passed through
		// as it is, for one).
		$raws = array('preview', 'modal', 'modaljusers', 'raw', 'xrechnung', 'pdf');

		$app = \Secretary\Joomla::getApplication();
		$user = \Secretary\Joomla::getUser();
		$business = \Secretary\Application::company();

		$view = $app->input->getCmd('view', 'dashboard');
		$layout = $app->input->getCmd('layout', '');
		$task = $app->input->getCmd('task', '');
		$format = $app->input->getCmd('format', '');
		$app->input->set('view', $view);
		$app->input->set('layout', $layout);
		$app->input->set('task', $task);

		// Every form here sends its task field, empty or not, and most have it at
		// the end. Without one the form did not arrive completely: the connection
		// stalled longer than the web server waits, or it has more fields or data
		// than PHP accepts. The page alone would look as if it had been saved.
		// (On the site, a post to a list may be another extension's.)
		if ($app->input->getMethod() === 'POST' && !$app->input->post->exists('task') && !$app->input->get->exists('task')
			&& ($app->isClient('administrator') || $layout === 'edit'))
		{
			$app->enqueueMessage(Text::_('COM_SECRETARY_FORM_INCOMPLETE'), 'error');
		}

		$canSee = $user->authorise('core.manage', 'com_secretary');
		
        if ($app->isClient('site'))
		{
			$single = Secretary\Application::getSingularSection($view);
			$canSee = $user->authorise('core.show', 'com_secretary.' . $single);

			$parts = explode(".", $task);
			
            if (in_array($view, array('dashboard')) || in_array($parts[0], array('ajax')))
			{
				$canSee = $user->authorise('core.show', 'com_secretary.business');
            }
		}
        else
		{
			$canDo = \Secretary\Helpers\Access::getActions($view);
			$canSee = boolval($canDo->get('core.show'));
		}

		if ($view === 'dashboard')
		{
			$canSee = true;
		}

		if ((\Secretary\Helpers\Access::checkAdmin()) || $canSee)
		{
			if (!empty($business) || ($view == 'business' && $layout == 'edit'))
			{
				// Display raw content body without anything
				if (
					strpos($task, 'ajax') !== false || $task == 'ajax'
					|| ($app->input->getCmd('tmpl') == 'component') || in_array($layout, $raws) || in_array($format, $raws)
				)
				{
					parent::display($cachable, $urlparams);
				}
                else
				{
					// Display everything
					echo '<div class="secretary-layout">';

					if ($app->isClient('administrator') && !($view == 'template' && $layout == 'edit'))
					{
						echo Secretary\Navigation::getSidebar();
                    }

					echo '<div class="secretary-container">';

					if ($app->isClient('administrator'))
					{
						echo \Secretary\HTML::_('layout.latestVersionMsg');
						echo \Secretary\HTML::_('layout.topToolbar');
                    }
					parent::display($cachable, $urlparams);

					echo \Secretary\HTML::_('layout.footer', $app->isClient('administrator'));
					echo '</div></div>';
				}
			}
            else
			{
				echo \Secretary\HTML::_('business.startBusiness');
			}
		}
        else
		{
			echo '<div class="secretary-message secretary-message-danger">' . Text::_('JERROR_ALERTNOAUTHOR') . '</div>';
			
            return false;
		}

		return $this;
	}
}