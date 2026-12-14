<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryViewItem extends \Joomla\CMS\MVC\View\HtmlView
{
    
    /**
     * Method to display the View
     *
     * {@inheritDoc}
     * @see \Joomla\CMS\MVC\View\HtmlView::display()
     */
	public function display($tpl = 'pdf')
	{
		
	    $app	= Secretary\Joomla::getApplication();
		$id		= $app->input->getInt('id');
		$download	= $app->input->getInt('download');
		
		// Dokumenttyp setzen
		$document = \Joomla\CMS\Factory::getDocument();
		$document->setMimeEncoding('application/pdf');
		
		// Only uploads: e-mailed PDFs are no longer stored (see Documents::pdf()).
		if ($id < 1)
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
		}

		$db = Secretary\Database::getDBO();
		$item = Secretary\Database::getQuery('uploads', intval($id), 'id', $db->qn(array('extension', 'itemID', 'business', 'title', 'folder')));

		if (empty($item->title))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
		}

		if (!\Secretary\Helpers\Uploads::canShow($item))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		$file = \Secretary\Helpers\Uploads::safeUploadPath($item->business . '/' . $item->folder . '/' . $item->title);

		if ($file === false || !is_file($file))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
		}

		$filename = $item->title;
		header('Content-Disposition: inline; filename="' . $filename . '"');
		header('Content-Transfer-Encoding: binary');
		header('Accept-Ranges: bytes');
		@readfile($file);

		// Download
		if ($download === 1)
		{
			\Joomla\CMS\Factory::getApplication()->setHeader('Content-Disposition','attachment;filename="'. $filename .'"');
		}
		
	}	
}
 