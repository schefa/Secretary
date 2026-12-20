<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryControllerItem extends Secretary\Controller\Form
{

	protected $app;
	protected $baseurl = null;
	protected $extension;
	protected $module;

	public function __construct($config = array())
	{
		parent::__construct($config);

		$this->app 			= \Secretary\Joomla::getApplication();
		$this->extension	= $this->app->input->getCmd('extension', 'status');
		$this->module		= $this->app->input->getCmd('module', 'system');
		$this->baseurl		= 'index.php?option=com_secretary&view=items&extension=' . $this->extension;
		$this->view_list = 'items';
		parent::__construct($config);
	}

	public function getModel($name = 'Item', $prefix = 'SecretaryModel', $config = array('ignore_request' => true))
	{
		return Secretary\Model::create($name, $prefix, $config);
	}

	/**
	 * Items (status, fields, settings, uploads, ...) are configuration: their
	 * view and model are for core.admin only, and so is the controller.
	 *
	 * {@inheritDoc}
	 * @see \Secretary\Controller\Form::allowAdd()
	 */
	protected function allowAdd($data = array())
	{
		return \Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary');
	}

	/**
	 * {@inheritDoc}
	 * @see \Secretary\Controller\Form::allowEdit()
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		return \Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary');
	}

	protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
	{
		$append = parent::getRedirectToItemAppend($recordId);
		$append .= '&extension=' . $this->extension;
		
        if ($this->extension == 'status')
		{
			$append .= '&module=' . $this->module;
		}
		
        return $append;
	}

	protected function getRedirectToListAppend()
	{
		$append = parent::getRedirectToListAppend();
		$append .= '&extension=' . $this->extension;
		
        return $append;
	}

	public function save($key = NULL, $urlVar = NULL)
	{
		parent::save();
		$task	= $this->getTask();
		
        if ($task == 'save')
		{
			if ($this->extension == 'settings')
			{
				$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=dashboard', false));
            }
            else
			{
				$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=' . $this->view_list . '&extension=' . $this->extension, false));
            }
		}
	}

	public function openFileDownload()
	{
		$id		= $this->app->input->getInt('id');

		if ($id > 0)
		{
			$item = $this->getUpload($id);
			$file = (!empty($item->title)) ? \Secretary\Helpers\Uploads::safeUploadPath($item->business . '/' . $item->folder . '/' . $item->title) : false;

			$allowed = !empty($item->title) && \Secretary\Helpers\Uploads::canShow($item);

			if ($allowed && $file !== false && is_file($file))
			{
				$filename = $item->title;

				// Clean
				while (@ob_end_clean());
				@clearstatcache();

				// Header
				header("MIME-Version: 1.0");
				header("Content-Type: " . mime_content_type($file));
				header("Content-Transfer-Encoding: binary");
				header("Content-Disposition: attachment; filename=\"$filename\"");
				header("Accept-Ranges: bytes");

				// Cache abstellen
				header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
				header("Expires: 0");
				header('Pragma: no-cache');

				// Leert den Ausgabepuffer 
				flush();

				// Ausgabeversuch
				@readfile($file);

				// Ende
				exit(0);
			}
            else
			{
				$this->setMessage(\Joomla\CMS\Language\Text::_(($allowed || empty($item->title)) ? 'JGLOBAL_RESOURCE_NOT_FOUND' : 'COM_SECRETARY_PERMISSION_FAILED'), 'error');
				$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=items&extension=uploads', false));
			}
		}
	}

	public function openFile()
	{
		$id		= $this->app->input->getInt('id');

        if ($id > 0)
		{
			$item = $this->getUpload($id);
			$file = (!empty($item->title)) ? \Secretary\Helpers\Uploads::safeUploadPath($item->business . '/' . $item->folder . '/' . $item->title) : false;

			$allowed = !empty($item->title) && \Secretary\Helpers\Uploads::canShow($item);

			if (!$allowed || $file === false || !is_file($file))
			{
				$this->setMessage(\Joomla\CMS\Language\Text::_(($allowed || empty($item->title)) ? 'JGLOBAL_RESOURCE_NOT_FOUND' : 'COM_SECRETARY_PERMISSION_FAILED'), 'error');
				$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=items&extension=uploads', false));

				return;
            }

			$ext = explode('.', strtolower($item->title));
			$fileType = \Secretary\Helpers\Uploads::whatFileType(end($ext));

			if ($fileType == 'pdf')
			{
				$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=item&task=openFile&format=pdf&id=' . $id, false));
            }
            elseif ($fileType == 'image')
			{
				// Read image path, convert to base64 encoding
				$imageData = base64_encode(file_get_contents($file));
				$src = 'data: ' . mime_content_type($file) . ';base64,' . $imageData;

				echo '<img src="' . $src . '">';

				$this->app->close();
            }
            else
			{
				$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&task=item.openFileDownload&id=' . $id, false));
            }
		}
	}

	/**
	 * Loads an uploads row with everything the access check needs
	 *
	 * @param int $id
	 * @return object|null
	 */
	private function getUpload($id)
	{
		$db = \Secretary\Database::getDBO();

		return Secretary\Database::getQuery('uploads', intval($id), 'id', $db->qn(array('extension', 'itemID', 'business', 'title', 'folder')));
	}
}
