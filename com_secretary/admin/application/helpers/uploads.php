<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

use Joomla\Filesystem\File;

defined('_JEXEC') or die;

class Uploads
{
	protected static $_file = array();
	private static $_uploadedFile = array();

	/**
	 * Deny rules for the uploads root. Apache 2.4 (mod_authz_core) and the 2.2
	 * syntax both deny, so the folder stays closed whether or not the host loads
	 * mod_access_compat. Same content as admin/htaccess.txt.
	 */
	const DENY_HTACCESS = "Options -Indexes\n"
		. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
		. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n";

	/**
	 * Makes sure the uploads root carries its deny .htaccess.
	 *
	 * The uploads live inside the web root, and the installer only writes the
	 * .htaccess once. Anything that replaces the folder afterwards - a restore,
	 * a manual copy, a bind mount over it - silently drops the protection, and
	 * invoices and e-mailed PDFs become downloadable by anyone who knows a file
	 * name. Called on every request, so a missing file is recreated at once; an
	 * existing one is never touched, so local additions survive.
	 *
	 * @param string|null $root uploads root, defaults to the component's
	 * @return bool true if the protection file is in place
	 */
	public static function protectRoot($root = null)
	{
		$root = $root ?? SECRETARY_ADMIN_PATH . '/uploads';
		$file = $root . '/.htaccess';

		if (is_link($file))
		{
			// Never write through a link; report it so it gets looked at.
			return false;
		}

		if (is_file($file))
		{
			return true;
		}

		if (!is_dir($root) && !@mkdir($root, 0755, true))
		{
			return false;
		}

		return @file_put_contents($file, self::DENY_HTACCESS, LOCK_EX) === strlen(self::DENY_HTACCESS);
	}

	/**
	 * Resolves a path under the uploads root and confirms it doesn't escape it - defends
	 * against path traversal if a business/folder/title value is ever crafted or corrupted.
	 * Shared by every read/delete site that builds an uploads path from a DB row.
	 *
	 * @param string $relativePath path relative to the uploads root, e.g. "12/emails/invoice.pdf"
	 * @param string $within folder below the uploads root the path has to stay in, e.g. "12/emails"
	 * @return string|false absolute, contained path, or false if it escapes the uploads root (or that
	 *                      folder) or doesn't exist
	 */
	public static function safeUploadPath($relativePath, $within = '')
	{
		$base = realpath(SECRETARY_ADMIN_PATH . '/uploads' . (($within !== '') ? '/' . $within : ''));
		$target = realpath(SECRETARY_ADMIN_PATH . '/uploads/' . $relativePath);

		if ($base === false || $target === false || strpos($target, $base . DIRECTORY_SEPARATOR) !== 0)
		{
			return false;
		}

		return $target;
	}

	/**
	 * Whether the current user may see an uploaded file. The file of a record
	 * (a document's attachment, a contact's picture, a business's logo) is for
	 * whoever may see the record: Access::canSee(), the rule of its single view
	 * and PDF, or Access::showTask() for a task's. A file of no record, or of
	 * one deleted since, is for those who manage the uploads list (Configure)
	 * and of the active business: deleting a document must not open its
	 * attachment to everyone with Show.
	 *
	 * @param object $item uploads row with business, extension and itemID
	 * @return bool
	 */
	public static function canShow($item)
	{
		if (empty($item))
		{
			return false;
		}

		$section = \Secretary\Application::getSingularSection($item->extension ?? '');
		$table   = \Secretary\Application::$sections[$section] ?? '';
		$itemId  = (int) ($item->itemID ?? 0);

		// A task's file, for those who may see the task (tasks have no section of their own)
		if ($itemId > 0 && ($item->extension ?? '') === 'tasks')
		{
			$task = \Secretary\Database::getQuery('tasks', $itemId, 'id', 'id,business,projectID');

			return !empty($task) && Access::showTask($task);
		}

		if ($itemId > 0 && in_array($table, \Secretary\Database::$secretary_tables))
		{
			$record = \Secretary\Database::getQuery($table, $itemId);

			if (!empty($record))
			{
				return Access::canSee($section, $record);
			}
		}

		$company = \Secretary\Application::company();

		return !empty($company['id'])
			&& (int) ($item->business ?? 0) === (int) $company['id']
			&& \Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary');
	}

	public static function whatFileType($title)
	{
		switch ($title)
		{
			case 'jpg':
			case 'jpeg':
			case 'png':
			case 'gif':
			case 'bmp':
				return 'image';
				break;
			case 'pdf':
				return 'pdf';
				break;
			default:
				return false;
				break;
		}
	}

	/**
	 * Shows an uploaded file: an image inline, any other file as its name with
	 * preview (PDFs) and download buttons.
	 *
	 * @param object $item uploads row
	 * @param string $class
	 * @param string $size image width
	 * @param boolean $return return the HTML instead of printing it
	 * @return boolean|string|null false without a file
	 */
	public static function getUploadFile($item, $class = NULL, $size = NULL, $return = FALSE)
	{
		$output = self::getUploadImage($item, $class, $size);

		if ($output === '')
		{
			$output = self::fileButtons($item, $class);
		}

		if ($output === '')
		{
			return false;
		}

		if ($return)
		{
			return $output;
		}

		echo $output;
	}

	/**
	 * The file attached to a record, for its detail page
	 *
	 * @param integer $id    the record's upload id, 0 for none
	 * @param integer $width image width
	 * @return string HTML; "None" without a file the user may see
	 */
	public static function attachment($id, $width = 200)
	{
		$item = ((int) $id > 0) ? \Secretary\Database::getQuery('uploads', (int) $id) : null;
		$file = self::canShow($item) ? self::getUploadFile($item, '', $width, true) : false;

		return $file ?: \Joomla\CMS\Language\Text::_('COM_SECRETARY_NONE');
	}

	/**
	 * An uploaded image as an <img> with its data inline; '' for any other or
	 * a missing file. Templates ({logo}, {contact-upload}) take images only.
	 *
	 * @param object $item uploads row
	 * @param string $class
	 * @param string $size image width
	 * @return string
	 */
	public static function getUploadImage($item, $class = NULL, $size = NULL)
	{
		$file = self::uploadedFile($item);
		$parts = explode('.', strtolower($item->title ?? ''));

		if ($file === false || self::whatFileType(end($parts)) != 'image')
		{
			return '';
		}

		// Assume image type is jpeg
		$mime_type = "image/jpeg";

		if (function_exists("mime_content_type"))
		{
			$mime_type = mime_content_type($file);
		}

		// The image itself, as a data: URI: a PDF loads no file (see
		// MPDFStrategy::offline())
		$src = 'data:' . $mime_type . ';base64,' . base64_encode(file_get_contents($file));

		$class = (!empty($class)) ? 'class="' . $class . '"' : '';
		$width = (!empty($size)) ? 'width="' . $size . '"' : '';

		return '<img ' . $width . ' ' . $class . ' src="' . $src . '">';
	}

	/**
	 * A file that is no image: its name, a preview button for PDFs and a
	 * download button for those who may see it. '' without a file.
	 *
	 * @param object $item uploads row
	 * @param string $class
	 * @return string
	 */
	private static function fileButtons($item, $class = NULL)
	{
		if (self::uploadedFile($item) === false || empty($item->extension))
		{
			return '';
		}

		$parts = explode('.', strtolower($item->title));
		$words = explode(" ", $item->title);

		$output = array();
		$output[] = '<div class="secretary-btn-group ' . htmlspecialchars((string) $class, ENT_QUOTES, 'UTF-8') . '">';
		$output[] = '<span class="secretary-btn">' . htmlspecialchars(implode(" ", array_splice($words, 0, 10)), ENT_QUOTES, 'UTF-8') . '</span>';

		if (self::whatFileType(end($parts)) == 'pdf')
		{
			\Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager()
				->useScript('joomla.dialog-autocreate');

			$previewUrl = 'index.php?option=com_secretary&task=item.openFile&id=' . $item->id;
			$output[] = '<a class="secretary-btn secretary-btn-upload" href="' . $previewUrl . '" data-joomla-dialog=\'{"popupType": "iframe", "src": "' . $previewUrl . '"}\'><i class="fa fa-eye"></i></a>';
		}

		if (self::canShow($item))
		{
			$output[] = '<a class="secretary-btn secretary-btn-upload" href="index.php?option=com_secretary&task=item.openFileDownload&id=' . $item->id . '"><i class="fa fa-download"></i></a>';
		}

		$output[] = '</div>';

		return implode('', $output);
	}

	/**
	 * The path of an upload's file, false if it is missing.
	 *
	 * @param object $item uploads row with business, folder and title
	 * @return string|false
	 */
	private static function uploadedFile($item)
	{
		if (empty($item) || empty($item->title))
		{
			return false;
		}

		$file = self::safeUploadPath($item->business . '/' . $item->folder . '/' . $item->title);

		return ($file !== false && is_file($file)) ? $file : false;
	}

	/**
	 * Replaces or deletes the upload of a record by the form's file and
	 * "delete" box
	 *
	 * @param string    $folder        folder under the business's uploads ('document')
	 * @param string    $extension     the record's table, without prefix ('documents')
	 * @param mixed     $upload_title  jform[upload_title] as posted: the record's upload id
	 * @param int|false $newID         the record's id; empty stores the file without an upload record
	 * @param array     $files         the form's files, else the request's
	 * @return string|false the stored file's path, false when none was stored
	 */
	public static function upload($folder, $extension, $upload_title, $newID = FALSE, $files = array())
	{

		$input = \Secretary\Joomla::getApplication()->input;
		$user = \Secretary\Joomla::getUser();

		if (!$user->authorise('core.upload', 'com_secretary'))
		{
			throw new \Exception(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		$checkBox = $input->get('deleteDocument');

		// The form's upload (jform[upload_title]) is replaced or deleted only
		// if it is the record's own: the id comes from the request.
		$ownUpload = self::recordUpload($upload_title, $extension, $newID);

		if (isset($checkBox))
		{
			if ($ownUpload > 0)
			{
				$uploadObj = \Joomla\CMS\Table\Table::getInstance("Uploads", "SecretaryTable");
				$uploadObj->delete($ownUpload);
			}

			return false;
		}
        else
		{
			if (empty($files))
			{
				$files = $input->files->get('jform');
            }

			$key = "" . $files['upload']['size'] . $files['upload']['name'] . "";
			
            if (!isset(self::$_uploadedFile[$key]))
			{
				self::$_uploadedFile[$key] = $files['upload'];
				self::$_uploadedFile[$key]['uploaded'] = false;
				
                if (is_uploaded_file(self::$_uploadedFile[$key]['tmp_name']))
				{
					self::$_uploadedFile[$key]['is_uploaded_file'] = true;
                }
                else
				{
                    self::$_uploadedFile[$key]['is_uploaded_file'] = false;
                }
            }

            if (!empty(self::$_uploadedFile[$key]['name']) && true === self::$_uploadedFile[$key]['is_uploaded_file'])
			{
                if ($ownUpload > 0)
                {
                    $uploadObj = \Joomla\CMS\Table\Table::getInstance("Uploads", "SecretaryTable");
                    $uploadObj->delete($ownUpload);
                }
                self::$_uploadedFile[$key]['uploaded'] = self::uploadDocument(self::$_uploadedFile[$key], $newID, $folder, $extension);
            }

			return self::$_uploadedFile[$key]['uploaded'];
		}
	}

	/**
	 * The id of the upload a form posted if it belongs to the record being
	 * saved, else 0.
	 *
	 * @param mixed  $uploadId  jform[upload_title] as posted
	 * @param string $extension the record's table, without prefix ('documents')
	 * @param int    $itemID    the record's id
	 * @return int
	 */
	private static function recordUpload($uploadId, $extension, $itemID)
	{
		$uploadId = (is_numeric($uploadId)) ? (int) $uploadId : 0;

		if ($uploadId < 1 || (int) $itemID < 1)
		{
			return 0;
		}

		$upload = \Secretary\Database::getQuery('uploads', $uploadId, 'id', 'id,extension,itemID', 'loadObject', true);

		return (!empty($upload) && $upload->extension === $extension && (int) $upload->itemID === (int) $itemID) ? $uploadId : 0;
	}

	private static function uploadDocument($files, $itemID = FALSE, $folder = 'document', $extension = '')
	{
		// Beleg Upload
		$app = \Secretary\Joomla::getApplication();
		$business = \Secretary\Application::company();

		// Check Parameter
		$params = \Secretary\Application::parameters();
		$allowedExt = $params->get('documentExt');
		$allowedSize = $params->get('documentSize', 1000000);

		if (empty($files['name']) || !($files['is_uploaded_file']))
		{
			return false;
		}

		if ($files['size'] > $allowedSize)
		{
			$app->enqueueMessage(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_DOCUMENT_INVALID_SIZE', \Secretary\Utilities\Number::human_filesize($allowedSize)), 'error');
			
            return false;
		}

		//check the file extension is ok
		if (!self::checkExtension($files['name'], $allowedExt))
		{
			$app->enqueueMessage(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_DOCUMENT_INVALID_EXTENSION', $allowedExt), 'error');
			
            return false;
		}

		// Endung OK
		// $files['name'] = date('Y-m-d_H-i-s',$itemID).'_'. $files['name'];
		$safeName = basename($files['name']);
		$fileNamePathName = (!empty($itemID)) ? ($itemID . '_' . $safeName) : (date('Y-m-d') . '_' . $safeName);
		$uploadPath = SECRETARY_ADMIN_PATH . '/uploads/' . $business['id'] . '/' . $folder . '/' . $fileNamePathName;

		// Existiert in der UploadRoutine
		if (isset($files['uploaded']) && strlen($files['uploaded']) > 0 && File::copy($files['uploaded'], $uploadPath))
		{
			self::_updateTables($extension, $itemID, $folder, $fileNamePathName, $business['id']);
			
            return $uploadPath;
		}
        elseif (File::upload($files['tmp_name'], $uploadPath))
		{
			// Messages are HTML: a file's name is text.
			$app->enqueueMessage(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_UPLOAD_SUCCESSFUL', htmlspecialchars($files['name'], ENT_QUOTES, 'UTF-8')), 'notice');

			// Without a record the caller stores the upload's row (the uploads list's form)
			if (!empty($itemID))
			{
				self::_updateTables($extension, $itemID, $folder, $fileNamePathName, $business['id']);
            }

			return $uploadPath;
		}

		return false;
	}

	/**
	 * Updates tables after upload
	 * 
	 * @param string $section
	 * @param int $itemID
	 * @param string $folder
	 * @param string $fileNamePathName
	 * @param int $businessID
	 */
	private static function _updateTables($section, $itemID, $folder, $fileNamePathName, $businessID)
	{
		// Allow only secretary tables
		if (!in_array($section, \Secretary\Database::$secretary_tables))
		{
			throw new \Exception('Table not allowed: ' . $section);
		}

		// Update Upload Table
		$db = \Secretary\Database::getDBO();
		// description has no default (TEXT NOT NULL): strict mode refuses the row without it
		$col = array('itemID', 'title', 'extension', 'folder', 'business', 'created', 'description');
		$val = array(intval($itemID), $db->quote($fileNamePathName), $db->quote($section), $db->quote($folder), (int) $businessID, $db->quote(date('Y-m-d H:i:s')), $db->quote(''));
		$uploadId = \Secretary\Database::insert('uploads', $col, $val);

		// Update Upload Id for Section
		$fields = array($db->qn('upload') . ' = ' . ((int) $uploadId));
		$conditions = array($db->qn('id') . ' = ' . ((int) $itemID));

		$query = $db->getQuery(true);
		$query->update($db->quoteName('#__secretary_' . $db->escape($section)));
		$query->set($fields);
		$query->where($conditions);
		$db->setQuery($query);
		$result = $db->execute();
	}

	/**
	 * Method to check if file is allowed
	 * 
	 * @param string $fileName
	 * @param array|string $allowedExt
	 * @return boolean
	 */
	public static function checkExtension($fileName, $allowedExt)
	{

		$uploadedFileNameParts = explode('.', $fileName);
		$uploadedFileExtension = array_pop($uploadedFileNameParts);

		$validFileExts = explode(',', $allowedExt);
		$extOk = false;

		foreach ($validFileExts as $key => $value)
		{
			if ($value == $uploadedFileExtension)
			{
				$extOk = true;
			}
		}
		
        return $extOk;
	}

	/**
	 * The id of an upload that belongs to no record, for a new record to take
	 * it over (secf, from the uploads list). Only one the user may open
	 * (canShow()): an upload of the active business, for those with Configure.
	 *
	 * @param int $fileID
	 * @return NULL|integer
	 */
	public static function checkEmptyFileId($fileID)
	{
		if (!is_int($fileID) || $fileID < 1)
		{
			return NULL;
		}

		if (!array_key_exists($fileID, self::$_file))
		{
			$file = \Secretary\Database::getQuery('uploads', $fileID, 'id', 'id,business,extension,itemID');
			self::$_file[$fileID] = (isset($file->id) && (int) $file->itemID === 0 && self::canShow($file)) ? (int) $file->id : NULL;
		}

        return self::$_file[$fileID];
	}

	/**
	 * Method to connect a file id to an section item
	 * 
	 * @param int $itemId
	 * @param int $fileId
	 * @param string $section
	 */
	public static function connectFileWithSheet($itemId, $fileId, $section)
	{
		$db = \Secretary\Database::getDBO();

		// Update Uploads
		$query = $db->getQuery(true);
		$query->update($db->quoteName('#__secretary_uploads'))
			->set($db->quoteName('itemID') . ' = ' . ((int) $itemId))
			->set($db->quoteName('extension') . ' = ' . $db->quote($section))
			->where($db->quoteName('id') . ' = ' . ((int) $fileId));
		$db->setQuery($query);
		$db->execute();

		// Update Document
		$query = $db->getQuery(true);
		$query->update($db->quoteName('#__secretary_' . $db->escape($section)))
			->set($db->quoteName('upload') . '=' . ((int) $fileId))
			->where($db->quoteName('id') . '=' . ((int) $itemId));
		$db->setQuery($query);
		$db->execute();
	}
}