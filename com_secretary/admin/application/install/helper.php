<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

 
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Cache\Cache;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\File;
use Joomla\Archive\Archive;

class SecretaryInstall
{

	public function getDbType()
	{
		return Factory::getDbo()->name == "postgresql" ? 'postgresql' : 'mysql';
	}

	public function updateDatabase($newVersion, $oldversion = null, $ignoreVersions = null)
	{
		$updates = array();

		// Get All update files for Database
		$files = Folder::files(COM_SECRETARY_INSTALLER_ADMINPATH . '/application/install/sql/updates/' . $this->getDbType() . '/', '\.sql$');

		foreach ($files as $file)
		{
			$updateVersion = str_replace('.sql', '', $file);

			// Update
			if (!empty($oldversion))
			{
				if (version_compare($updateVersion, $oldversion, '>'))
				{
					$updates[] = $this->updateSQL($file);
				}
			}
            else
			{
				// Ignore old versions after installation.sql file was updated
				if (!empty($ignoreVersions) && version_compare($updateVersion, $ignoreVersions, '<='))
				{
					continue;
                }

				// Installation
				if (version_compare($newVersion, $updateVersion, '>='))
				{
					$updates[] = $this->updateSQL($file);
                }
			}
		}

		if (!empty($updates))
		{
			$message = implode('<br>', $updates);
		}
        else
		{
			$message = '<p>Database is up to date!</p>';
		}

		return $message;
	}

	/**
	 * Install database updates
	 * 
	 * @param string $file
	 * @return boolean|string
	 */
	private function updateSQL($file)
	{
		$db = Factory::getDbo();
		$buffer = file_get_contents(COM_SECRETARY_INSTALLER_ADMINPATH . '/application/install/sql/updates/' . $this->getDbType() . '/' . $file);

		// Graceful exit and rollback if read not successful
		if ($buffer === false)
		{
			\Joomla\CMS\Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('JLIB_INSTALLER_ERROR_SQL_READBUFFER'), 'warning');
			
            return false;
		}

		// Create an array of queries from the sql file. Joomla's installer runs
		// the same files first (<update><schemas>); a statement marked
		// CAN FAIL (adding a column that may exist) may fail here as there.
		$marker = '/** CAN FAIL **/';
		$queries = \Joomla\CMS\Installer\Installer::splitSql($buffer);

		$update_count = 0;
		
        if (count($queries ?? []) != 0)
		{
			// Process each query in the $queries array (split out of sql file).
			foreach ($queries as $query)
			{
				$query = trim($query);
				
                if ($query != '' && $query[0] != '#')
				{
					$canFail = strtoupper(substr($query, -strlen($marker) - 1)) === $marker . ';';
					$query = $canFail ? substr($query, 0, -strlen($marker) - 1) . ';' : $query;

					try
					{
						$db->setQuery($query)->execute();
					}
					catch (\RuntimeException $e)
					{
						if (!$canFail)
						{
							\Joomla\CMS\Log\Log::add(\Joomla\CMS\Language\Text::sprintf('JLIB_INSTALLER_ERROR_SQL_ERROR', $e->getMessage()), \Joomla\CMS\Log\Log::WARNING, 'jerror');

							return false;
						}
					}

					$update_count++;
				}
            }
		}

		return $file . ' executed';
	}

	/**
	 * Method to check if some folders exists
	 * 
	 * @return string Message
	 */
	public function checkFolder()
	{
		$uploadfolder = JPATH_ADMINISTRATOR . "/components/com_secretary/uploads";
		$message = '<h4>' . \Joomla\CMS\Language\Text::_('Files & Folders') . '</h4>';

		// Check default upload directory
		if (!Folder::exists($uploadfolder))
		{
			if (Folder::create($uploadfolder, 0755))
			{
				// copy the index.html to the new folder
				$data = "<html>\n<body bgcolor=\"#FFFFFF\">\n</body>\n</html>";
				File::write($uploadfolder . DIRECTORY_SEPARATOR . "index.html", $data);
				$message .= '<p>' . \Joomla\CMS\Language\Text::sprintf("Folder <strong><em>%s</em></strong> created!", "<em>../com_secretary/<strong>uploads</strong></em>") . '</p>';
			}
		}
        else
		{
			$message .= "-";
		}

		$message .= $this->secureFolder();
		$message .= $this->customFiles();

		return $message;
	}

	/**
	 * Create or keep custom user files (like custom.css). The package must not
	 * contain them: Joomla copies its media over the site's before this runs.
	 * 
	 * @return string Message
	 */
	private function customFiles()
	{
		$dest = JPATH_SITE . '/media/secretary/css/custom.css';
		
        if (is_file($dest))
		{
			return "<p>custom.css exists</p>";
		}

		if ($fh = fopen($dest, 'w'))
		{
			$stringData = "/* @package com_secretary */";
			fwrite($fh, $stringData, 1024);
			fclose($fh);
			
            return "<p>custom.css created</p>";
		}
	}

	/**
	 * Secures upload folder with .htaccess from direct access
	 * 
	 * @return string Message
	 */
	private function secureFolder()
	{
		// check folder protection situation
		$source = COM_SECRETARY_INSTALLER_ADMINPATH . '/htaccess.txt';
		$dest = JPATH_ADMINISTRATOR . '/components/com_secretary/uploads/.htaccess';

		if (!is_file($dest))
		{
			// copy and rename the htaccess
			if (File::exists($source))
			{
				File::copy($source, $dest);
				$msg = ('.htaccess created for ../uploads');
			}
            else
			{
				$msg = ('Error ! .htaccess not created for ../uploads');
			}
			
            return '<p>' . $msg . '</p>';
		}
		
        return "";
	}

	/**
	 * Message after successful installation
	 * 
	 * @param number $version
	 * @param string $message
	 * @param string $messageInstall
	 */
	public function message($version, $message, $messageInstall = "")
	{

		$this->cleanCache();

		$html[] = '<style>.readonly { padding: 10px 0 30px; font-family: Arial; font-size:13px !important; font-weight: normal !important; text-align: justify; color: #4d4d4d; line-height: 24px; } 
			.readonly h1 { clear:both; font-family:Verdana,Geneva,sans-serif; font-size:38px;letter-spacing:3px;margin:30px 6px 16px;padding:0;color:#333;text-shadow:0 1px 1px #ddd;font-weight:600; } 
			.readonly h1 .green { color:#690; }
			.readonly p { margin: 0 6px 10px } 
			.readonly p.license {font-size: 11px; margin: 15px 6px 30px; padding: 6px 0; }
			.install-notes{background-color:#eee;padding:6px 9px;border:1px solid #ddd;max-width:620px;}
			.install-notes h3{border-bottom:1px solid #ddd;padding:0 0 10px;}
			.install-notes h4{}
			.tooltip-content { display: none; }
			.tip-text span.readonly { display: none; }
			.tip-text span.tooltip-content { display: block; }.btn-group{margin-bottom:20px;}
			.principle{max-width:620px;font-size:17px;}
			.secretary-principle-img{float:right;max-width:120px;margin-left:20px;margin-bottom:13px;}
			.nextsteps{padding:10px 10px 30px;}
			</style>';

		$html[] = '<div class="readonly">';
		// echo '<img class="secretary_image pull-right" src="'.JURI::root().'media/secretary/images/secretary_medium_logo.png" />';
		$html[] = "<h1><span class='green'>SECRETARY</span> <small>" . $version . "</small></h1>";
		$html[] = "<p>Copyright © Fjodor Schäfer | <a href='https://github.com/schefa/Secretary' target='_blank'>Homepage</a></p>";


		if (!empty($messageInstall))
		{
			$html[] = $messageInstall;
		}

		$html[] = '<div class="install-notes">';
		$html[] = '<h3>Installation Notes</h3>';
		$html[] = $message;
		$html[] = '</div><p class="license">Secretary is released under the <a target="_blank" href="http://www.gnu.org/licenses/gpl-2.0.html">GNU/GPL v2 license.</a></p>';
		$html[] = "</div>";

		echo implode("", $html);
	}

	/**
	 * Removes from an installed folder what the package's folder does not have.
	 *
	 * @param   string  $installed  A folder of the installed component
	 * @param   string  $package    The same folder in the package
	 * @param   array   $keep       Names of files to leave, such as the site's own
	 */
	public function removeObsolete($installed, $package, $keep = array())
	{
		if (!is_dir($installed))
		{
			return;
		}

		foreach (iterator_to_array(new \FilesystemIterator($installed)) as $entry)
		{
			$counterpart = $package . '/' . $entry->getFilename();

			if ($entry->isDir() && !$entry->isLink())
			{
				$this->removeObsolete($entry->getPathname(), $counterpart, $keep);
			}
			elseif (!file_exists($counterpart) && !in_array($entry->getFilename(), $keep))
			{
				try
				{
					File::delete($entry->getPathname());
				}
				catch (\RuntimeException $e)
				{
					// A file left over is no reason to fail an update that is done
					\Joomla\CMS\Log\Log::add($e->getMessage(), \Joomla\CMS\Log\Log::WARNING, 'jerror');
				}
			}
		}

		// A folder the package dropped goes too, unless something is left in it
		if (!is_dir($package) && !(new \FilesystemIterator($installed))->valid())
		{
			rmdir($installed);
		}
	}

	/**
	 * Cleans cache
	 * 
	 * @param string $group
	 * @param number $client_id
	 */
	protected function cleanCache($group = 'com_secretary', $client_id = 0)
	{
		$conf = Factory::getConfig();
		$app = Factory::getApplication();

		$options = array(
			'defaultgroup' => ($group) ? $group : (isset($this->option) ? $this->option : Factory::getApplication()->input->get('option')),
			'cachebase' => ($client_id) ? JPATH_ADMINISTRATOR . '/cache' : $conf->get('cache_path', JPATH_SITE . '/cache'),
			'result' => true,
		);

		$cache = Cache::getInstance('callback', $options);
		$cache->clean();

		// Trigger the onContentCleanCache event.
		$app->triggerEvent('onContentCleanCache', $options);
	}



	/** ******************************************/
	/** ************ Major Changes ***************/
	/** ******************************************/

	public function _update_3_2_0()
	{
		$db = Factory::getDbo();
		$location = 'https://raw.githubusercontent.com/schefa/Secretary/refs/heads/master/secretary.xml';

		$query = $db->getQuery(true);

		$query = $db->getQuery(true);
		$query->select('name')
			->from($db->qn('#__update_sites'))
			->where($db->qn('name') . '=' . $db->quote('com_secretary'));
		$db->setQuery($query);
		$hasValue = $db->loadResult();

		if (!empty($hasValue))
		{
			$query = $db->getQuery(true);
			$query->update('#__update_sites');
			$query->set('location = ' . $db->quote($location));
			$query->where('name =' . $db->quote('com_secretary'));
			$db->setQuery($query);
			$db->execute();
		}
        else
		{
			$object = new stdClass;
			$object->name = 'com_secretary';
			$object->type = 'extension';
			$object->enabled = 1;
			$object->extra_query = '';
			$object->location = $location;
			$result = $db->insertObject('#__update_sites', $object);
		}
	}

	public function _update_2_0_5()
	{

		$db = Factory::getDbo();
		$query = $db->getQuery(true);
		$db->setQuery('SELECT id,connections FROM #__secretary_subjects WHERE connections != ""');
		$subjects = $db->loadObjectList();

		foreach ($subjects as $subject)
		{
			if ($connections = json_decode($subject->connections))
			{
				$db->setQuery('DELETE FROM `#__secretary_connections` WHERE extension = ' . $db->quote('subjects') . ' AND ( one = ' . (int) $subject->id . ' OR two = ' . (int) $subject->id . ')');
				$db->execute();

				foreach ($connections as $idx => $feature)
				{
					foreach ($feature as $key => $value)
					{
						if ($key == 'id')
						{
							$db->setQuery('INSERT INTO `#__secretary_connections` (`extension`,`one`,`two`,`note`)
                	                   VALUES (' . $db->quote('subjects') . ',' . (int) $subject->id . ',' . (int) $value . ',' . $db->quote($feature->note) . ')');
							$db->execute();
						}
					}
				}
			}
		}
	}
}