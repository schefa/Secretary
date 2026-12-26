<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;


class SecretaryModelItem extends \Joomla\CMS\MVC\Model\AdminModel
{
	/**
	 * The sections edited as items, each with its table, form and layout
	 */
	public const EXTENSIONS = array('currencies', 'entities', 'fields', 'settings', 'status', 'uploads');

	protected $app;
	protected $business;
	protected $extension;
	protected $item;

	/**
	 * Class constructor
	 * 
	 * @param array $config
	 */
	public function __construct($config = array())
	{
		$this->app 			= \Secretary\Joomla::getApplication();
		$this->extension	= $this->app->input->getCmd('extension', 'status');

		// The extension names the table and form: only these are items
		if (!in_array($this->extension, self::EXTENSIONS, true))
		{
			throw new Exception(\Joomla\CMS\Language\Text::_('JGLOBAL_RESOURCE_NOT_FOUND'), 404);
		}

		$this->business		= Secretary\Application::company();
		parent::__construct($config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::populateState()
	 */
	protected function populateState()
	{
		$pk = $this->app->input->getInt('id');
		$this->setState($this->getName() . '.id', $pk);

		$params = Secretary\Application::parameters();
		$this->setState('params', $params);
	}

	/**
	 * The items are the component's settings: as their list and form, they
	 * are for those who may configure it. Delete on the component alone is
	 * not enough.
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::canDelete()
	 */
	protected function canDelete($record)
	{
		return \Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary');
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\BaseDatabaseModel::getTable()
	 */
	public function getTable($type = 'Status', $prefix = 'SecretaryTable', $config = array())
	{
		$type = $this->extension;
		
        return \Joomla\CMS\Table\Table::getInstance($type, $prefix, $config);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::getForm()
	 */
	public function getForm($data = array(), $loadData = true)
	{
		$form = $this->loadForm('com_secretary.' . $this->extension, $this->extension, array('control' => 'jform', 'load_data' => $loadData));
		
        if (empty($form))
		{
            return false;
		}

		if ($this->extension == 'settings')
		{
			foreach ($this->getItem()->params as $key => $val)
			{
				// Attributes take text only: settings saved before 4.5.0 also
				// hold the permission widgets' asset ids, an array
				if (is_scalar($val))
				{
					$form->setFieldAttribute($key, 'default', $val);
				}
			}
		}

		// The cleaner filter stores text HTML-encoded. loadFormData() shows the
		// title decoded; the other such values are too, else every save
		// encodes them once more ("ver&amp;ouml;ffentlichen").
		foreach ($form->getFieldset() as $field)
		{
			$name  = $field->fieldname;
			$value = $form->getValue($name);

			if ($name !== 'title' && is_string($value) && (string) $form->getFieldAttribute($name, 'filter') === 'Secretary\Utilities::cleaner')
			{
				$form->setValue($name, null, Secretary\Utilities::cleaner($value, true));
			}
		}

		return $form;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\FormModel::loadFormData()
	 */
	protected function loadFormData()
	{
		$data = $this->app->getUserState('com_secretary.edit.' . $this->extension . '.data', array());
		
        if (empty($data))
		{
			$data = $this->getItem();

			if (isset($data->title))
			{
				$data->title = Secretary\Utilities::cleaner($data->title, true);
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

		if (empty($this->_item) && ($item = parent::getItem($pk)))
		{
			if (empty($item->business))
			{
				$item->business = $this->business['id'];
			}

			switch ($this->extension)
			{
				case ('fields'):
					$item->title = \Joomla\CMS\Language\Text::_($item->title);
					
                    if (!empty($item->values) && ($values = json_decode($item->values)))
					{
						if (is_array($values))
						{
							$newValues = array();
							
                            foreach ($values as $value)
							{
								$newValues[] = \Joomla\CMS\Language\Text::_($value);
							}
							$item->values = json_encode($newValues);
                        }
					}

					if ($item->type === 'html')
					{
						$item->standard = strip_tags((string) $item->standard, \Secretary\Helpers\Items::$allowedHTML);
					}
                    else
					{
						$item->standard = strip_tags((string) $item->standard);
					}

					break;

				case ('status'):
					$item->title = \Joomla\CMS\Language\Text::_($item->title);
					$item->description = \Joomla\CMS\Language\Text::_($item->description);

					if (empty($item->extension))
					{
						$module	= $this->app->input->getCmd('module', 'system');
						$item->extension = $module;
					}
					break;

				case ('uploads'):
					$item->upload = $item->id;
					
                    if (!empty($item->id) && !empty($item->title))
					{
						// Served through the access-checked task; the folder itself is closed to the web.
						$item->link = \Joomla\CMS\Router\Route::_('index.php?option=com_secretary&task=item.openFile&id=' . (int) $item->id);
					}
					break;

				case 'settings':

					// The form offers the colour scheme the pages show
					$item->params['templateColor'] = \Secretary\HTML::_('layout.templateColor', $item->params['templateColor'] ?? null);

					$item->params['products_columns'] = (isset($item->params['products_columns'])) ? ($item->params['products_columns']) : (\Secretary\Helpers\Products::$selectedColumns);

					if (is_array($item->params['products_columns']))
					{
						$item->params['products_columns'] = json_encode($item->params['products_columns']);
					}

					$item->params['contacts_columns'] = (isset($item->params['contacts_columns'])) ? ($item->params['contacts_columns']) : (\Secretary\Helpers\Subjects::$selectedColumns);

					if (is_array($item->params['contacts_columns']))
					{
						$item->params['contacts_columns'] = json_encode($item->params['contacts_columns']);
					}

					break;
			}
			$this->_item = $item;
		}

		return $this->_item;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\MVC\Model\AdminModel::save()
	 */
	public function save($data)
	{
		// Initialise variables; 
		$user	= \Secretary\Joomla::getUser();
		$table	= $this->getTable();
		$key	= $table->getKeyName();
		$pk		= (!empty($data[$key])) ? $data[$key] : (int)$this->getState($this->getName() . '.id');

		// Access checks.
		if (!$user->authorise('core.admin', 'com_secretary'))
		{
			throw new Exception(\Joomla\CMS\Language\Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
		}

		// Allow an exception to be thrown.
		try
		{
			// Load the row if saving an existing record.
			if ($pk > 0)
			{
				$table->load($pk);

				if ($this->extension === 'status' || $this->extension === 'fields')
				{
					$data = $this->keepLanguageKeys($data, $table, ($this->extension === 'status') ? array('title', 'description') : array('title'));
				}
			}

			switch ($this->extension)
			{
				case 'fields':
					// A query field runs its values as SQL for a Super User,
					// a search field names a table: only a Super User sets
					// one up or changes it (the type list offers them to no
					// one else)
					$superUserTypes = array('sql', 'search');

					if ((in_array($data['type'] ?? '', $superUserTypes, true) || ($pk > 0 && in_array($table->type, $superUserTypes, true)))
						&& !\Secretary\Helpers\Access::checkAdmin())
					{
						$this->setError(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSION_FAILED'));

						return false;
					}

					if ($data['type'] == 'list')
					{
						$reOrder = array();

						// The form shows the values translated, as text (the
						// browser decodes "Eintr&auml;ge"): one posted back
						// unchanged keeps its stored language key
						$stored = ($pk > 0) ? json_decode((string) $table->values, true) : null;

                        foreach ((array) ($data['values'] ?? array()) as $value)
						{
							$key = $value['key'];

							if (is_array($stored) && isset($stored[$key]) && is_string($stored[$key])
								&& html_entity_decode(\Joomla\CMS\Language\Text::_($stored[$key]), ENT_QUOTES | ENT_HTML5, 'UTF-8') === $value['value'])
							{
								$value['value'] = $stored[$key];
							}

							$reOrder[$key] = $value['value'];
						}
						$data['values']	= json_encode($reOrder);
					}

					if (empty($data['title']))
					{
						$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', 'No Title'));
						
                        return false;
					}

					if (empty($data['hard']))
					{
						$data['hard'] = str_replace(' ', '', strtolower($data['title']));
					}
					break;

				case 'settings':

					// Get the original POST data
					$data	= $this->app->input->post->getVar('jform', array(), 'post', 'array');

					// The permission widgets post their asset ids; their rules
					// save on their own, and in the settings the ids broke the
					// form (getForm())
					unset($data['id'], $data['rules']);

					$data['products_columns'] = $this->getAcceptedCols($data, 'products_columns', \Secretary\Helpers\Products::$selectedColumns);
					$data['contacts_columns'] = $this->getAcceptedCols($data, 'contacts_columns', \Secretary\Helpers\Subjects::$selectedColumns);
					$data['params'] = json_encode($data);

					\Secretary\Helpers\Access::restoreDefaultSectionAssets();
					break;

				case 'uploads':
					if (!$user->authorise('core.upload', 'com_secretary'))
					{
						$this->setError(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'));

                        return false;
					}

					// A stored upload keeps its file, business, section, record
					// and date: the form changes its description only.
					if ($pk > 0)
					{
						foreach (array('business', 'extension', 'itemID', 'folder', 'title', 'created') as $column)
						{
							$data[$column] = $table->$column;
						}

						break;
					}

					// A new one is a file for the active business, in its
					// section's folder, of no record yet
					$files  = $this->app->input->files->get('jform');
					$folder = Secretary\Application::getSingularSection($data['extension'] ?? '');

					if (empty($files['upload']['name']))
					{
						$this->setError(\Joomla\CMS\Language\Text::_('COM_SECRETARY_NO_FILE_SELECTED'));

                        return false;
					}

					if (empty($folder))
					{
						$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', \Joomla\CMS\Language\Text::_('COM_SECRETARY_SECTION')));

                        return false;
					}

					// The helper refuses a file too large or of a type not
					// allowed, with its own message
					$stored = \Secretary\Helpers\Uploads::upload($folder, $data['extension'], '', 0, $files);

					if (empty($stored))
					{
						$this->setError(\Joomla\CMS\Language\Text::_('JLIB_MEDIA_ERROR_UPLOAD_INPUT'));

                        return false;
					}

					$data['business']    = (int) $this->business['id'];
					$data['itemID']      = 0;
					$data['folder']      = $folder;
					$data['title']       = basename($stored);
					$data['created']     = date('Y-m-d H:i:s');
					$data['description'] = (string) ($data['description'] ?? '');
					break;
			}

			// Bind the data.
			if (!$table->bind($data))
			{
				$this->setError($table->getError());
				
                return false;
			}

			// Store the data.
			if (!$table->store())
			{
				$this->setError($table->getError());
				
                return false;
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

	/**
	 * Keeps the stored language keys (COM_SECRETARY_STATUS_UNPUBLISHED) of
	 * the values the form posts back unchanged: it shows their translation,
	 * and storing that would lose every other language.
	 *
	 * @param array                    $data    the validated form data
	 * @param \Joomla\CMS\Table\Table $table   the stored record
	 * @param string[]                 $columns the translated columns
	 * @return array the data to store
	 */
	private function keepLanguageKeys(array $data, $table, array $columns)
	{
		$form = $this->getForm(array(), false);

		foreach ($columns as $column)
		{
			$stored = (string) ($table->$column ?? '');

			if ($stored === '' || !isset($data[$column]))
			{
				continue;
			}

			// As getItem() and the form show it, through the form's filter
			$shown    = Secretary\Utilities::cleaner(\Joomla\CMS\Language\Text::_($stored), true);
			$filtered = $form->filter(array($column => $shown));

			if (($filtered[$column] ?? null) === $data[$column])
			{
				$data[$column] = $stored;
			}
		}

		return $data;
	}

	private function getAcceptedCols(&$data, $dataFieldName, $allCols, $standardIfEmpty = 'title')
	{

		$ac = array();
		
        if (isset($data[$dataFieldName]))
		{
			foreach ($allCols as $name => $value)
			{
				if ((in_array($name, $data[$dataFieldName])))
				{
					$ac[] = $name;
				}
            }
		}
		
        if (empty($ac))
		{
			$ac = array($standardIfEmpty);
		}

		return ($ac);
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
