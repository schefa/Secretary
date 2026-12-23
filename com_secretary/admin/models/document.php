<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryModelDocument extends \Joomla\CMS\MVC\Model\AdminModel
{
	protected static $_item = array();

	protected $business;
	protected $catid;
	protected $locationId;
	protected $productId;
	protected $productUsage;
	protected $subject;
	protected $subjectIds;
	protected $fileId;
	protected $time_id;
	protected $text_prefix = 'com_secretary';

	private $_uploadFile = array();

	/**
	 * Class constructor
	 * 
	 * @param array $config
	 */
	public function __construct($config = array())
	{
		$jinput = \Secretary\Joomla::getApplication()->input;
		$this->catid = $jinput->getInt('catid');
		$this->locationId = $jinput->getInt('location');

		$this->fileId = $jinput->getInt('secf');
		$this->time_id = $jinput->getInt('tid');
		$this->productUsage = $jinput->getInt('pusage');

		// Contacts a new document is made for: an id, or a list of them as [1,2]
		$this->subjectIds = $this->visibleContacts(json_decode((string) $jinput->getString('subject', ''), true));
		$this->subject = (count($this->subjectIds) === 1) ? $this->subjectIds[0] : null;

		$pIds = $jinput->getVar('pid');
		$this->productIds = (!empty($pIds)) ? (array_map('intval', explode(',', $pIds))) : null;

		$this->business = Secretary\Application::company();
		parent::__construct($config);
	}

	/**
	 * Ids of the contacts several new documents are made for
	 *
	 * @return  integer[]
	 */
	public function getSubjectIds()
	{
		return $this->subjectIds;
	}

	/**
	 * Of the given contacts those the user may see: a document copies the
	 * address of its contact.
	 *
	 * @param   mixed  $ids  Contact id or ids
	 *
	 * @return  integer[]
	 */
	private function visibleContacts($ids)
	{
		return array_values(array_filter(Secretary\Database::ids($ids), function ($id) {
			$contact = Secretary\Database::getQuery('subjects', $id, 'id', 'id,business,created_by');

			return !empty($contact) && \Secretary\Helpers\Access::canSee('subject', $contact);
		}));
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::populateState()
	 */
	protected function populateState()
	{
		$pk = \Secretary\Joomla::getApplication()->input->getInt('id');
		$this->setState($this->getName() . '.id', $pk);

		$params = Secretary\Application::parameters();
		$this->setState('params', $params);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::canDelete()
	 */
	protected function canDelete($record)
	{
		return \Secretary\Helpers\Access::canDelete($record, 'document');
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\BaseDatabaseModel::getTable()
	 */
	public function getTable($type = 'Document', $prefix = 'SecretaryTable', $config = array())
	{
		return \Joomla\CMS\Table\Table::getInstance($type, $prefix, $config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::getForm()
	 */
	public function getForm($data = array(), $loadData = true)
	{
		$form = $this->loadForm('com_secretary.document', 'document', array('control' => 'jform', 'load_data' => $loadData));
		
        if (empty($form))
		{
			return false;
		}
		
        return $form;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::loadFormData()
	 */
	protected function loadFormData()
	{
		$data = \Secretary\Joomla::getApplication()->getUserState('com_secretary.edit.document.data', array());
		
        if (empty($data))
		{
			$data = $this->getItem();

			if (!isset($data->currency))
			{
				$data->currency = $this->business['currency'];
            }
			$data->title = Secretary\Utilities\Text::prepareTextarea($data->title);
			$data->text = Secretary\Utilities::cleaner($data->text, true);
			$data->text = Secretary\Utilities\Text::prepareTextarea($data->text);

			// Nr
			$data->nr = Secretary\Utilities::cleaner($data->nr, true);
			
            if (empty($data->nr) && !empty($data->category->number))
			{
				$data->nr = \Secretary\Helpers\Numbering::forCategory('documents', $data->catid, $data->category->number);
            }

			// Subject
            if (!empty($data->subject) && !is_array($data->subject))
			{
                $data->subject = (array) json_decode($data->subject);
        
                foreach ($data->subject as $x => $row)
                {
                    $data->subject[$x] = Secretary\Utilities::cleaner($row, true);
                }
            }

			// Produkte
            if (!empty($data->items) && ($products = json_decode($data->items, true)))
			{
                foreach ($products as $no => $product)
                {
                    foreach ($product as $key => $val)
                    {
                        $products[$no][$key] = Secretary\Utilities::cleaner($val, true);
                    }
                }
                $data->items = json_encode($products, true);
            }
		}
		
        return $data;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::getItem()
	 */
	public function getItem($pk = null)
	{
		if (empty(self::$_item[$pk]) && ($item = parent::getItem($pk)))
		{
			// Create document from an existing upload
			if (empty($item->upload) && !empty($this->fileId))
			{
				$item->upload = \Secretary\Helpers\Uploads::checkEmptyFileId($this->fileId);
			}

			if (!isset($item->taxtype))
			{
				$item->taxtype = $this->business['taxPrepo'];
			}

			if (empty($item->tax) || !is_float($item->tax))
			{
				$item->tax = $this->business['taxvalue'];
			}

			// Taxes
			$item->taxtotal_sum = 0;
			
            if ($taxtotals = json_decode($item->taxtotal ?? ''))
			{
				$taxtotal = array();
				
                if (is_numeric($taxtotals))
				{
					$taxtotals = array($taxtotals);
                }
				
                foreach ($taxtotals as $tax)
				{
					$taxtotal[] = round($tax, 2);
                }
				$item->taxtotal_sum = array_sum($taxtotal);
				
                if ((round($item->subtotal, 2) + array_sum($taxtotal)) < $item->total)
				{
					$item->subtotal = round($item->total, 2) - array_sum($taxtotal);
                }
			}

			$item->rabatt = (empty($item->rabatt)) ? 0 : $item->rabatt;
			$item->catid = (empty($item->catid)) ? $this->catid : $item->catid;

			// A document without an office gets the one of the list it is made from
			if (empty($item->office) && !empty($this->locationId))
			{
				$item->office = $this->locationId;
			}

			// Currency
			if (!isset($item->currency) && !empty($this->locationId))
			{
				$item->currency = Secretary\Database::getQuery('locations', (int) $this->locationId, 'id', 'currency', 'loadResult');
			}
            elseif (!isset($item->currency))
			{
				$item->currency = $this->business['currency'];
			}
			$item->currencySymbol = !empty($item->currency) ? Secretary\Database::getQuery('currencies', $item->currency, 'currency', 'symbol', 'loadResult') : '';

			// Contact
			if (empty($item->subjectid) && !empty($this->subject))
			{
				$item->subjectid = $this->subject;
				$item->subject = \Secretary\Helpers\Subjects::convertIDtoJSON($item->subjectid);
			}
			// Always hand the views an array - they index into subject[1..6] and
			// a document without a contact used to leave this null.
			if (!is_array($item->subject))
			{
				$item->subject = json_decode($item->subject ?? '', true) ?: [];
			}

			$item->category = Secretary\Database::getQuery('folders', intval($item->catid), 'id', 'number,alias,description,fields');

			// Default Text
			if ($item->id < 1)
			{
				if (!empty($item->category->description))
				{
					$item->text = $item->category->description;
				}
                elseif (empty($item->text))
				{
					$item->text = $this->business['defaultNote'];
				}
			}

			$item->message = array();
			$emailTemplateId = NULL;

			if (empty($item->createdEntry))
			{
				$item->createdEntry = time();
			}

			// Data fields	
			if (!empty($item->fields))
			{
				$fields = json_decode($item->fields, true);
				
                if (isset($fields['pUsage']))
				{
					$item->productUsage = $fields['pUsage'];
					unset($fields['pUsage']);
				}
				
                if (isset($fields['message']))
				{
					$item->message = $fields['message'];
					unset($fields['message']);
				}
				
                if (isset($fields['repetition']))
				{
					$item->repetition = \Secretary\Helpers\Times::repetitionSettings($fields['repetition']);
					unset($fields['repetition']);
				}
				$item->fields = \Secretary\Helpers\Items::rebuildFieldsForDocument($fields);
			}

			// Neues Dokument: Vererbung von Datenfeldern aus der Kategorie
			if (empty($item->id))
			{
				if (!empty($item->category->fields) && $catFields = json_decode($item->category->fields))
				{
					$searchArray = array('docsSoll', 'docsHaben', 'docsSollTax', 'docsHabenTax');
					$newFields = array();
					
                    foreach ($catFields as $key => $value)
					{
						// The category's templates, in the language of the user
						if ('template' === $value[3] && empty($item->template))
						{
							$item->template = \Secretary\Helpers\Templates::inLanguage($value[2]);
                        }
                        else
                        {
                            if ('pUsage' === $value[3] && empty($item->productUsage))
                            {
                                                    $item->productUsage = $value[2];
                            }
                            else
                            {
                                if ('emailtemplate' === $value[3] && empty($item->message))
                                            {
                                    $emailTemplateId = \Secretary\Helpers\Templates::inLanguage($value[2]);
                                }
                                elseif (!empty(array_intersect($searchArray, $value)))
                                            {
                                }
                                else
                                            {
                                    $newFields[$key] = $value;
                                }
                            }
                        }
					}
					$item->fields = \Secretary\Helpers\Items::rebuildFieldsForDocument($newFields);
				}
			}

			if (empty($item->template))
			{
				$item->template = 0;
			}

			if (!empty($this->productUsage))
			{
				$item->productUsage = $this->productUsage;
			}

			if (empty($item->items) && !empty($this->productIds))
			{
				// Buy and sell products
				$products = array();
				
                foreach ($this->productIds as $productId)
				{
					$productData = Secretary\Database::getQuery('products', (int) $productId, 'id', '0 as quantity,0 as total,title,description,entity,taxRate,priceCost,priceSale,id,business,created_by', 'loadAssoc');

					// The numbers come from the address: only products the user may see, with their prices
					if (!empty($productData) && \Secretary\Helpers\Access::canSee('product', $productData))
					{
						unset($productData['id'], $productData['business'], $productData['created_by']);
						$productData['price'] = ($item->productUsage == 2) ? $productData['priceCost'] : $productData['priceSale'];
						$products[] = $productData;
                    }
				}
				$item->items = json_encode($products, true);
			}
            elseif (empty($item->items) && !empty($this->time_id) && $this->canSeeProject($this->time_id))
			{
				$projectTitle = Secretary\Database::getQuery('times', $this->time_id, 'id', 'title', 'loadResult');
				$item->title = $projectTitle;

				// Projektaufgaben als Positionen
				$projectTasks = \Secretary\Helpers\Times::getProjectTasks($this->time_id);
				$products = array();
				
                foreach ($projectTasks as $task)
				{
					if (isset($task->title))
					{
						$product = array();
						$product['quantity'] = round($task->totaltime / 3600, 1);
						$product['total'] = 0;
						$product['title'] = $task->title;
						$product['description'] = (isset($task->description)) ? $task->description : '';
						$product['taxRate'] = 0;
						$product['entity'] = 'h';
						$product['price'] = 0;

						$products[] = $product;
                    }
                }
				$item->items = json_encode($products, true);
			}

			if (!isset($item->productUsage))
			{
				$item->productUsage = 0;
			}
			$item->title = stripslashes($item->title ?? '');
			$item->text = stripslashes($item->text ?? '');
			$item->document_title = (empty($item->category->alias)) ? \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT') : \Joomla\CMS\Language\Text::_($item->category->alias);
			
            if ($item->deadline == '0000-00-00')
			{
				$item->deadline = NULL;
			}

			$item->templateInfoFields = \Secretary\Helpers\Templates::getTemplateInfoFields((array) $item);
			$item->templateInfoFields['fields'] = \Secretary\Helpers\Templates::getExtraFields($item->fields, array('fields' => $this->getNewFields((array) $item)));

			// Email Template zuletzt wegen Betreff 
			if (empty($item->message) && ($emailTemplateId > 0))
			{
				$emailTemplate = Secretary\Database::getQuery('templates', (int) $emailTemplateId);
				
                if (!empty($emailTemplate))
				{
					$item->message['subject'] = \Secretary\Helpers\Templates::transformTitle($emailTemplate->title, array('subject' => $item->subjectid), $item->templateInfoFields);
					$item->message['template'] = (int) $emailTemplateId;
				}
			}
			
            if (!isset($item->message['template']))
			{
				$item->message['template'] = 0;
			}

			self::$_item[$pk] = $item;
		}

		return self::$_item[$pk] ?? false;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::save()
	 */
	public function save($data)
	{
		\Joomla\CMS\Session\Session::checkToken() or jexit(\Joomla\CMS\Language\Text::_('JINVALID_TOKEN'));

		$user = \Secretary\Joomla::getUser();
		$table = $this->getTable();
		$pk = (!empty($data['id'])) ? $data['id'] : (int) $this->getState($this->getName() . '.id');
		$this->_uploadFile = \Secretary\Joomla::getApplication()->input->files->get('jform');

		// Access
		if (!(\Secretary\Helpers\Access::checkAdmin()))
		{
			if (!$user->authorise('core.create', 'com_secretary.document') || ($pk > 0 && !$user->authorise('core.edit.own', 'com_secretary.document.' . $pk)))
			{
				throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
			}
		}

		try
		{
			// Existing record
			if ($pk > 0)
			{
				$table->load($pk);
			}

			// One new document for each of several contacts
			if (empty($pk) && count($this->subjectIds) > 1)
			{
				$numberFormat = Secretary\Database::getQuery('folders', (int) $data['catid'], 'id', 'number', 'loadResult');

				foreach ($this->subjectIds as $x => $subjectId)
				{
					// Each from the posted data, which saving changes
					$document = $data;
					$document['subject'] = json_decode(\Secretary\Helpers\Subjects::convertIDtoJSON($subjectId), true);
					$document['subjectid'] = $subjectId;

					// The form has the number of the first one
					if ($x > 0 && !empty($data['nr']) && !empty($numberFormat))
					{
						$document['nr'] = \Secretary\Helpers\Numbering::forCategory('documents', $data['catid'], $numberFormat);
					}

					$table = $this->getTable();

					if (!$this->_save($pk, $user, $table, $document))
					{
						return false;
					}
				}
			}
            else
			{
                if (!$this->_save($pk, $user, $table, $data))
				{
					return false;
                }
			}
		}
        catch (Exception $e)
		{
			$this->setError($e->getMessage());
			
            return false;
		}

		$pkName = $table->getKeyName();

		if (isset($table->$pkName))
		{
			$this->setState($this->getName() . '.id', $table->$pkName);
		}

		$this->cleanCache();
		
        return true;
	}

	private function _save(&$pk, &$user, &$table, &$data)
	{

		$table->prepareStore($data);

		if (!$table->bind($data))
		{
			$this->setError($table->getError());
			
            return false;
		}
		
        if (!$table->check())
		{
			$this->setError($table->getError());
			
            return false;
		}
		
        if (!$table->store())
		{
			$this->setError($table->getError());
			
            return false;
		}

		// Done // get new Id
		$newID = (int) $table->id;

		if (!empty($this->fileId))
		{
			// create document from file
			// ToDo : Unternehmensunabhängig
			$fileId = \Secretary\Helpers\Uploads::checkEmptyFileId($this->fileId);
			
            if ($fileId > 0)
			{
				\Secretary\Helpers\Uploads::connectFileWithSheet($newID, $fileId, 'documents');
			}
		}
        elseif (empty($this->fileId) && $user->authorise('core.upload', 'com_secretary'))
		{
			// Upload File
			$uploadTitle = (isset($data['upload_title'])) ? $data['upload_title'] : NULL;
			\Secretary\Helpers\Uploads::upload('document', 'documents', $uploadTitle, $newID, $this->_uploadFile);
		}

		// Activity
		\Secretary\Helpers\Activity::set('documents', ($pk > 0) ? 'edited' : 'created', $data['catid'], $newID);

		return true;
	}

	/**
	 * Whether a new document may be filled from a project (tid): a project
	 * the user may see in its single view, which is of the active business.
	 *
	 * @param   integer  $projectId  Id of the project
	 *
	 * @return  boolean
	 */
	private function canSeeProject($projectId)
	{
		$project = Secretary\Database::getQuery('times', (int) $projectId, 'id', 'id,extension,created_by', 'loadObject', true);

		return !empty($project) && $project->extension === 'projects'
			&& \Secretary\Helpers\Access::show('time', (int) $project->id, (int) $project->created_by);
	}

	private function getNewFields(array $item)
	{

		$newFields = array();
		$contact_fields = Secretary\Database::getQuery('subjects', intval($item['subjectid']), 'id', 'fields', 'loadResult');

		if (($item['id'] <= 0) && isset($item['category']) && $cf = json_decode($item['category']->fields ?? '', true))
		{
			$catFields = $cf;
		}
        else
		{
			$catFields = array();
		}

		if ($cf = json_decode($contact_fields ?? '', true))
		{
			$contactFields = $cf;
		}
        else
		{
			$contactFields = array();
		}
		$newFields = array_merge($catFields, $contactFields);

		return json_encode($newFields);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::batch()
	 */
	public function batch($commands, $pks, $contexts)
	{
		$done = \Secretary\Helpers\Batch::batch($this, 'documents', $commands, $pks);
		$this->cleanCache();

		return $done;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\BaseDatabaseModel::cleanCache()
	 */
	protected function cleanCache($group = null, $client_id = 0)
	{
		parent::cleanCache('com_secretary');
	}
}