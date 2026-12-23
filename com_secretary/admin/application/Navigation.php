<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

defined('_JEXEC') or die;

require_once SECRETARY_ADMIN_PATH . '/application/NavigationModel.php';

class Navigation
{

	/**
	 * Creates and renders the Sidebar
	 * 
	 * @return string sidebar
	 */
	public static function getSidebar()
	{

		$app = Joomla::getApplication();
		// Default to '' rather than null: these end up as strpos() needles and
		// in string concatenation further down, and none of them is set on e.g.
		// the component's dashboard URL.
		$view = $app->input->getCmd('view', '');
		$extension = $app->input->getCmd('extension', '');
		$layout = $app->input->getCmd('layout', '');
		$catid = $app->input->getInt('catid', 0);
		$sidebarToggle = (int) $app->getUserState('filter.toggleSidebar');
		$html = array();
		$isEditForm = false;

		switch ($view)
		{
			case 'item':
			case 'items':
				$view = $extension;
				break;
		}

		if ($layout == 'edit')
		{
			$isEditForm = true;
			$app->input->set('hidemainmenu', true);
		}

		$sidebarClass = ($sidebarToggle == 0) ? '' : ' hidden-sidebar';

		$html[] = '<div class="secretary-sidebar-container' . $sidebarClass . '">';
		$html[] = '<div class="secretary-topbar-brand"><a class="secretary-topbar-brand-title" href="https://github.com/schefa/Secretary" target="_blank">Secretary</a></div>';
		$html[] = self::createSubmenu($view, $isEditForm, $catid) . '</div>';

		return implode($html);
	}

	/**
	 * Create a toolbar Button (save, edit, delete, etc.)
	 * 
	 * @param string $taskName name of the task to execute
	 * @param string $taskTitle Title of the task to display
	 * @param bool $check execute only when items in the list are selected
	 * @param string $cssClass additional CSS classes
	 * @param string $icon Font-Awesome Icon
	 * 
	 * @return string Button
	 */
	public static function ToolbarItem($taskName, $taskTitle, $check = false, $cssClass = '', $icon = NULL)
	{
		if ($check == true)
		{
			$onclick = "if (document.adminForm.boxchecked.value==0){";
			$onclick .= "alert('" . \Joomla\CMS\Language\Text::_('COM_SECRETARY_NAVBAR_ERROR_NO_SELECTION') . "');";
			$onclick .= "} else { Joomla.submitbutton('" . $taskName . "'); }";
		}
        else
		{
			$onclick = "Joomla.submitbutton('" . $taskName . "')";
		}

		$result = array();
		$result[] = '<button type="button" class="' . trim('secretary-btn ' . $cssClass) . '" onclick="' . $onclick . '">';
		
        if (!empty($icon))
		{
			$result[] = '<span class="fa ' . $icon . '"></span>';
		}
		$result[] = \Joomla\CMS\Language\Text::_($taskTitle);
		$result[] = '</button>';

		return implode("\n", $result);
	}

	/**
	 * The letter a list is filtered by: a to z, or empty for none
	 *
	 * @return string
	 */
	public static function activeLetter()
	{
		$letter = strtolower((string) Joomla::getApplication()->input->getCmd('letter', ''));

		return preg_match('/^[a-z]$/', $letter) ? $letter : '';
	}

	/**
	 * The condition of a letter of the alphabetical toolbar. An umlaut stands
	 * under its vowel, as in a phone book, in both forms it can be stored in
	 * (Utilities::storedForms()).
	 *
	 * @param   string  $column  Column, quoted as needed
	 * @param   string  $letter  a to z, see activeLetter()
	 *
	 * @return  string
	 */
	public static function letterCondition($column, $letter)
	{
		$db = Database::getDBO();
		$umlaut = array('a' => 'ä', 'o' => 'ö', 'u' => 'ü')[$letter] ?? $letter;
		$matches = array();

		foreach (array_unique(array_merge(array($letter), Utilities::storedForms($umlaut))) as $start)
		{
			$matches[] = 'LOWER(' . $column . ') LIKE ' . $db->quote($start . '%');
		}

		return '(' . implode(' OR ', $matches) . ')';
	}

	/**
	 * Displays an alphabetical toolbar to filter by letter. A letter keeps
	 * the list's other filters, the active one removes its filter again, and
	 * the list's form sends it along: sorting or searching keeps it.
	 *
	 * @param string $view   current view
	 * @param array  $filters the list's other filters from its address, as name => value
	 */
	public static function displayAlphabeticalToolbar($view, array $filters = array())
	{
		$result = array();
		$active = self::activeLetter();
		$filters = array_map('rawurlencode', array_filter(array_map('strval', $filters), 'strlen'));

		$result[] = '<div class="secretary-btn-group secretary-choices secretary-letters">';

        foreach (range('a', 'z') as $letter)
		{
			if ($letter === $active)
			{
				$link = Route::create($view, $filters);
				$result[] = '<a class="secretary-btn letter active" aria-current="true" title="'
					. htmlspecialchars(\Joomla\CMS\Language\Text::_('COM_SECRETARY_RESET_FILTER'), ENT_QUOTES, 'UTF-8')
					. '" href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">' . strtoupper($letter) . '</a>';
				continue;
			}

			$link = Route::create($view, $filters + array('letter' => $letter));
			$result[] = '<a class="secretary-btn letter" href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">' . strtoupper($letter) . '</a>';
		}
		$result[] = "</div>";

		if ($active !== '')
		{
			$result[] = '<input type="hidden" name="letter" value="' . $active . '" />';
		}

		echo implode($result);
	}

	/**
	 * Prepares the menu items
	 * 
	 * @param array $categories
	 * @return array
	 */
	private static function createMenuItems(&$categories)
	{
		$user = Joomla::getUser();
		$links = array();
		$sublinks = array();

		// Counter
		$contactsCounter = NULL;

		// Menu START, with a line under Secretary's name
		$links[] = NavigationModel\Factory::create(new NavigationModel\Item(1, 'dashboard', 'fa-dashboard', 'COM_SECRETARY_DASHBOARD', true));

		if ($user->authorise('core.show', 'com_secretary.business'))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\Item(2, 'businesses', 'fa-home', 'COM_SECRETARY_BUSINESS'));
		}
		
        if ($user->authorise('core.show', 'com_secretary.location'))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\Item(3, 'locations', 'fa-cube', 'COM_SECRETARY_LOCATIONS'));
		}
		
        if ($user->authorise('core.show', 'com_secretary.reports'))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\Item(4, 'reports', 'fa-bar-chart', 'COM_SECRETARY_REPORTS'));
		}
		// Katogerien	
		if ($user->authorise('core.show', 'com_secretary.folder'))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\Item(4, 'folders', 'fa-columns', 'COM_SECRETARY_CATEGORIES', true));
		}

		// Dokumente
		if ($user->authorise('core.show', 'com_secretary.document'))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\ItemAccordion(20, 'COM_SECRETARY_DOCUMENTS', '', 'fa-file', 3, 'documents', 'documents&catid=0'));
			
            if (!empty($categories['documents'][0]->id))
			{
				foreach ($categories['documents'] as $konto)
				{
					if (isset($konto->id))
					{
						$sublinks['documents'][] = NavigationModel\Factory::create(new NavigationModel\SubItem(20, 'documents&catid=' . $konto->id, $konto->title, null, $konto->id));
					}
                }
			}
		}

		// Kontakte
		if ($user->authorise('core.show', 'com_secretary.subject'))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\ItemAccordion(30, 'COM_SECRETARY_SUBJECTS', '', 'fa-users', 4, 'subjects', 'subjects&catid=0', $contactsCounter));
			
            if (!empty($categories['subjects'][0]->id))
			{
				foreach ($categories['subjects'] as $konto)
				{
					if (isset($konto->id))
					{
						$sublinks['subjects'][] = NavigationModel\Factory::create(new NavigationModel\SubItem(30, 'subjects&catid=' . $konto->id, $konto->title, null, $konto->id));
					}
                }
			}
		}

		// Produkte
		if ($user->authorise('core.show', 'com_secretary.product'))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\ItemAccordion(40, 'COM_SECRETARY_PRODUCTS', '', 'fa-shopping-cart', 5, 'products', 'products&catid=0'));
			
            if (!empty($categories['products'][0]->id))
			{
				foreach ($categories['products'] as $konto)
				{
					if (isset($konto->id))
					{
						$sublinks['products'][] = NavigationModel\Factory::create(new NavigationModel\SubItem(40, 'products&catid=' . $konto->id, $konto->title, null, $konto->id));
					}
                }
			}
		}

		// Time Management
		if ($user->authorise('core.show', 'com_secretary.time'))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\ItemAccordion(80, 'COM_SECRETARY_TIMES', '', 'fa-calendar', 8, 'times', 'times&section=list'));
			$sublinks['times'][] = NavigationModel\Factory::create(new NavigationModel\SubItem(80, 'times&extension=events', 'COM_SECRETARY_EVENTS'));
			$sublinks['times'][] = NavigationModel\Factory::create(new NavigationModel\SubItem(80, 'times&extension=projects', 'COM_SECRETARY_PROJECTS'));
			$sublinks['times'][] = NavigationModel\Factory::create(new NavigationModel\SubItem(80, 'times&extension=locations', 'COM_SECRETARY_LOCATIONS'));
		}


		// Setup: what the records are made of, and Secretary itself. Its
		// headline only stands over links the user may follow.
		$setup = array();

		if ($user->authorise('core.show', 'com_secretary.template'))
		{
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(100, 'templates', 'fa-print', 'COM_SECRETARY_TEMPLATES'));
		}

		if ($user->authorise('core.admin', 'com_secretary'))
		{
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(101, 'items&extension=fields', 'fa-th-large', 'COM_SECRETARY_FIELDS'));
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(102, 'items&extension=status', 'fa-paperclip', 'JSTATUS'));
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(103, 'items&extension=entities', 'fa-text-height', 'COM_SECRETARY_ENTITIES'));
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(104, 'items&extension=currencies', 'fa-money', 'COM_SECRETARY_CURRENCIES'));
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(105, 'language', 'fa-globe', 'COM_SECRETARY_TRANSLATIONS'));
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(109, 'items&extension=uploads', 'fa-upload', 'COM_SECRETARY_FILES'));
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(111, 'database', 'fa-database', 'COM_SECRETARY_DATABASE'));
			$setup[] = NavigationModel\Factory::create(new NavigationModel\Item(112, 'item&id=1&layout=edit&extension=settings', 'fa-cog', 'COM_SECRETARY_SETTINGS'));
		}

		if (!empty($setup))
		{
			$links[] = NavigationModel\Factory::create(new NavigationModel\Headline('COM_SECRETARY_SETUP'));
			$links   = array_merge($links, $setup);
		}

		// Menu END

		return array('links' => $links, 'sublinks' => $sublinks);
	}

	private static function createSubmenu($active, $disabled = false, $itemCatid = NULL)
	{
		$app = Joomla::getApplication();
		$sidebarToggle = (int) $app->getUserState('filter.toggleSidebar');

		// Cache Instanz laden.
		$user = Joomla::getUser();
		$levels = $user->getAuthorisedViewLevels();
		asort($levels);
		$key = 'navigation' . implode(',', $levels) . '.' . $active . '.' . $disabled . '.' . $itemCatid;
		$cache = Joomla::getCache();
		$enabled = Application::parameters()->get('cache');

		if (($enabled == 0) || !($html = $cache->get($key)))
		{
			$catid = $app->input->getInt('catid');
			$view = $app->input->getString('view');
			$extension = $app->input->getString('extension');
			//$this->canDo		= parent::getActions();
			$html = array();
			$konten = array();

			// Get Business Data
			$business = Application::company();

			if ($selectedFolders = json_decode($business['selectedFolders'] ?? '', true))
			{
				foreach ($selectedFolders as $section => $categories)
				{
					if (is_string($section))
					{
						for ($i = 0; $i < count($categories ?? []); $i++)
						{
							$konten[$section][] = Database::getQuery('folders', (int) $categories[$i]);
						}
					}
				}
			}

			$html[] = '<div class="secretary-sidebar-nav">';
			$html[] = '	<ul class="secretary-nav">';

			// Printing Menu
			$menuItems = self::createMenuItems($konten);
			
            foreach ($menuItems['links'] as $link)
			{
				$class = '';
				
                if (isset($link->url))
				{
					if ((strpos($link->url, $active . '&catid=' . $itemCatid) !== false) && !empty($itemCatid) && empty($extension))
					{
						// Dokumente
						$class = 'active';
                    }
                    elseif (in_array($view, array('item', 'items'), true) && $link->url === 'items&extension=' . $extension)
					{
						// Data fields, status, units, currencies, files: their list or one of
						// their records. $active holds only the extension for these views
						$class = 'active';
                    }
                    elseif ((strpos($link->url, $active) !== false) && strpos($link->url, 'items') === false && empty($itemCatid))
					{
						$class = 'active';
                    }
                }
                elseif (!empty($link->accordionHeadline))
				{
                    $class = 'secretary-accordion-headline';
                }

                if ($link instanceof NavigationModel\Headline || $link->horzline)
				{
                    $class .= ' nav-headline';
                }

				$html[] = '<li class="' . $class . '">';

				$separator = (isset($link->separator) && isset($link->section) && !empty($menuItems['sublinks'][$link->section])) ? true : false;
				
                if ($separator)
				{
                            $html[] = '<span>';
                            (($link->separator == 3) || ($active == $link->section)) ? ($angle = 'down') : ($angle = 'left');
                            $html[] = '	<span class="fa secretary-accordion-toggle fa-angle-' . $angle . '" data-target="#accordion-' . $link->separator . '"></span>';
                }

				// Link <a> START
                if (!isset($link->headline))
				{
                    if (isset($link->url) && $disabled == false)
                    {
                        $url = ' href="index.php?option=com_secretary&view=' . $link->url . '"';
                    }
                    else
                    {
                        $url = ' class="nolink"';
                    }

                    if (isset($link->separator) && $disabled == false)
					{
                        $html[] = '<a' . $url . ' class="secretary-accordion">';
                    }
                    else
					{
                        $html[] = '<a' . $url . '>';
                    }
                }

                if (isset($link->icon))
				{
                    $html[] = '<span class="fa ' . $link->icon . '"></span>';
                }
				
                if (!isset($link->headline))
				{
                            $toggleSidebarTextClass = ($sidebarToggle == 0) ? '' : ' hide-sidebar-text';
                            $html[] = '<span class="nav-item-text' . $toggleSidebarTextClass . '">' . \Joomla\CMS\Language\Text::_($link->title) . '</span>';
                }
                else
				{
                            $html[] = '<span class="nav-headline-text">' . \Joomla\CMS\Language\Text::_($link->title) . '</span>';
                }

                if (!isset($link->headline))
				{
                    $html[] = '</a>';
                }

                if ($separator)
				{
                    $html[] = '</span>';
                }
				// Link <a> END

				$class = ''; // Reset

				// Submenu
                if (isset($link->separator))
				{
                    $accClass = isset($link->class) ? $link->class : '';
					
                    if (($link->separator == 3) || $active == $link->section)
                    {
						$accIn = 'block';
						$accClass .= ' out';
                    }
                    else
					{
                        $accIn = 'none';
                    }

					$html[] = '<ul class="secretary-accordion ' . $accClass . '" id="accordion-' . $link->separator . '" style="display:' . $accIn . ';">';

                    foreach ($menuItems['sublinks'] as $section => $sublinks)
					{
                        foreach ($sublinks as $sublink)
                        {
                            if ($sublink->pid == $link->id)
                            {
                                $class = '';
                                // Dokumente : Kategorien
                                if (isset($sublink->catid) && (($sublink->catid == $catid && empty($itemCatid)) || $sublink->catid == $itemCatid))
                                {
                                    $class = ' class="active"';
                                    // Kategorien 
                                }
                                elseif (isset($sublink->url) && ($sublink->url == $active . '&extension=' . $extension) !== false && empty($itemCatid))
                                {
                                    $class = ' class="active"';
                                }
                                elseif (isset($sublink->url) && $sublink->url == $view && empty($extension))
                                {
                                    $class = ' class="active"';
                                }

                                ($disabled == true) ? ($url = ' class="nolink"') : ($url = ' href="index.php?option=com_secretary&view=' . $sublink->url . '"');

                                $html[] = '<li' . $class . '><a' . $url . '>';

                                if (isset($sublink->icon))
                                {
                                    $html[] = '<span class="fa ' . $sublink->icon . '"></span>';
                                }

                                $html[] = '<span class="nav-item-text">' . \Joomla\CMS\Language\Text::_($sublink->title) . '</span></a>';
                            }
                        }
                    }

					$html[] = '</ul>';
                }

				$html[] = '</li>';
			}

			$html[] = '	</ul>';

			$html[] = '</div>';

			$html = implode("\n", $html);

			if ($enabled == 1)
			{
				$cache->store($html, $key);
			}
		}

		return $html;
	}

}