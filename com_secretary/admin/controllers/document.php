<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryControllerDocument extends Secretary\Controller\Form
{

	protected $app;
	protected $catid;
	protected $fileId;
	protected $id;
	protected $location;
	protected $subject;
	protected $view_list;

	/**
	 * Class constructor
	 * 
	 * @param array $config
	 */
	public function __construct($config = array())
	{
		$this->app = \Secretary\Joomla::getApplication();
		$this->id = $this->app->input->getInt('id');
		$this->catid = $this->app->input->getInt('catid', 0);
		$this->fileId = $this->app->input->getInt('secf');
		$this->location = $this->app->input->getInt('location');

		// Contacts of a new document: an id, or a list of them as [1,2]
		$contacts = \Secretary\Database::ids(json_decode((string) $this->app->input->getString('subject', ''), true));
		$this->subject = empty($contacts) ? '' : '[' . implode(',', $contacts) . ']';
		$this->view_list = 'documents';
		parent::__construct($config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\FormController::getModel()
	 */
	public function getModel($name = 'Document', $prefix = 'SecretaryModel', $config = array('ignore_request' => true))
	{
		return Secretary\Model::create($name, $prefix, $config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\FormController::getRedirectToItemAppend()
	 */
	protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id')
	{
		$append = parent::getRedirectToItemAppend($recordId);
		$append .= '&catid=' . $this->catid;
		
        if (!empty($this->fileId))
		{
			$append .= '&secf=' . $this->fileId;
		}
		
        if (!empty($this->location))
		{
			$append .= '&location=' . $this->location;
		}
		
        if (empty($this->id) && !empty($this->subject))
		{
			$append .= '&subject=' . $this->subject;
		}
		
        return $append;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\FormController::getRedirectToListAppend()
	 */
	protected function getRedirectToListAppend()
	{
		$append = parent::getRedirectToListAppend();
		$append .= '&catid=' . $this->catid;
		
        if (!empty($this->location))
		{
			$append .= '&location=' . $this->location;
		}
		
        return $append;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\FormController::batch()
	 */
	public function batch($model = null)
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));
		$model = $this->getModel('Document');
		$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=' . $this->view_list . $this->getRedirectToListAppend(), false));
		
        return parent::batch($model);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Controller\FormController::save()
	 */
	public function save($key = NULL, $urlVar = NULL)
	{
		$saved = parent::save($key, $urlVar);

		// The same contacts as the model made a document for
		$contacts = empty($this->id) ? $this->getModel()->getSubjectIds() : array();

		if ($saved && count($contacts) > 1)
		{
			$this->setMessage(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_DOCUMENTS_X_CREATED', count($contacts)));
		}

		$task = $this->getTask();
		
        if ($task == 'save')
		{
			$this->setRedirect(\Joomla\CMS\Router\Route::_('index.php?option=com_secretary&view=' . $this->view_list . '&catid=' . $this->catid, false));
		}

		return $saved;
	}

	/**
	 * Sends the document to its contact (the e-mail dialog's send button).
	 */
	public function email()
	{
		$this->sendEmail(false);
	}

	/**
	 * Sends the document to the current user (the e-mail dialog's test button).
	 */
	public function testemail()
	{
		$this->sendEmail(true);
	}

	/**
	 * Answers an e-mail button in the JSON it reads.
	 *
	 * @param   boolean  $test  To the current user instead of the contact
	 */
	private function sendEmail($test)
	{
		$this->checkAjaxToken();

		$id = $this->app->input->getInt('id', 0);
		$item = ($id > 0) ? $this->getModel()->getItem($id) : false;

		echo json_encode(\Secretary\Email::emailDocument($item, $test));
		$this->app->close();
	}

	/**
	 * The e-mail buttons call these tasks with a GET request: without the
	 * token, a link opened by a Super User would send mail on their behalf.
	 * Answers in the JSON the buttons read.
	 */
	private function checkAjaxToken()
	{
		if (!\Joomla\CMS\Session\Session::checkToken('get'))
		{
			echo json_encode(array('msg' => \Joomla\CMS\Language\Text::_('JINVALID_TOKEN'), 'msgClass' => 'error', 'result' => false));
			$this->app->close();
		}
	}
}