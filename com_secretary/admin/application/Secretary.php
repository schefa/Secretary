<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;

if (!defined('SECRETARY_ADMIN_PATH'))
{
    define('SECRETARY_ADMIN_PATH', JPATH_ADMINISTRATOR . '/components/com_secretary');
}

\Secretary\Application::loadFunctionsFromFolder(SECRETARY_ADMIN_PATH . '/application/');
\Secretary\Application::loadFunctionsFromFolder(SECRETARY_ADMIN_PATH . '/application/helpers/');
\Secretary\Application::loadFunctionsFromFolder(SECRETARY_ADMIN_PATH . '/application/utilities/');

require_once SECRETARY_ADMIN_PATH . '/application/pdf/pdf.php';

/**
 * PHP doesnt support enumerator
 * 
 * @author schefa
 */
abstract class DataTypeEnum
{
    const String = "string";
    const Textarea = "textarea";
    const Clean = "clean";
    const Integer = "integer";
    const Float = "float";
    const Money = "money";
    const Date = "date";
    const ImageFile = "imagefile";
}

class Application
{

    private static $_params;
    protected static $_company = array();
    public static $version = "";
    public static $lastversion = false;

    /**
     * Singular => Database Tables
     */
    public static $sections = array(
        'component' => 'component',
        'system' => 'system',
        // however not the database table!
        'business' => 'businesses',
        'document' => 'documents',
        'folder' => 'folders',
        'item' => 'items',
        'product' => 'products',
        'reports' => 'reports',
        'location' => 'locations',
        'subject' => 'subjects',
        'time' => 'times',
        'template' => 'templates',
    );

    /**
     * Get the current company
     * 
     * @return array company
     */
    public static function company()
    {
        if (empty(self::$_company))
			{
            $db = Database::getDBO();
            $q = $db->getQuery(true);
            $q->select('*')
                ->from($db->qn('#__secretary_businesses'))
                ->where($db->qn('home') . '=1');

            $db->setQuery($q);
            $company = $db->loadAssoc();

            if (!empty($company))
				{
                $company['currencySymbol'] = Database::getQuery('currencies', $company['currency'], 'currency', 'symbol', 'loadResult');
            }

            self::$_company = $company;
        }
        
        return self::$_company;
    }

    /**
     * Get Secretary configuration settings
     * 
     * @return \JRegistry parameter settings
     */
    public static function parameters()
    {
        if (empty(self::$_params))
			{
            $db = Database::getDBO();
            $q = $db->getQuery(true);
            $q->select('params')
                ->from($db->qn('#__secretary_settings'))
                ->where($db->qn('id') . '=1');

            $db->setQuery($q);
            $result = $db->loadResult();
            $return = new Registry(json_decode($result, true));
            self::$_params = $return;
        }
        
        return self::$_params;
    }

    /**
     * Current Secretary version
     * 
     * @return string
     */
    public static function getVersion()
    {
        if (empty(self::$version))
			{
            $xmlPath = SECRETARY_ADMIN_PATH . "/secretary.xml";
            
            if (file_exists($xmlPath))
				{
                $xml = simplexml_load_file($xmlPath);
                self::$version = $xml->version;
            }
        }
        
        return self::$version;
    }

    /**
     * The URL of one of Secretary's media files, e.g. "js/secretary.js", which
     * changes whenever the file does: a browser keeps no outdated copy of it
     * after an update, also of one that comes without a new release number.
     *
     * @param   string  $file  Path below media/secretary
     *
     * @return  string
     */
    public static function asset($file)
    {
        $path = JPATH_ROOT . '/media/secretary/' . $file;
        $version = is_file($path) ? filemtime($path) : self::getVersion();

        return SECRETARY_MEDIA_PATH . '/' . $file . '?v=' . $version;
    }

    /**
     * Get latest version via webservice, for the optional "update available" notice
     *
     * Every backend page asks for it, so a server that cannot reach GitHub must
     * not hold the page up: one attempt of a few seconds, and its failure is
     * kept in the cache like an answer.
     *
     * @return string latest version, empty when it is not known
     */
    public static function getLatestVersion()
    {
        if (self::$lastversion !== false)
        {
            return self::$lastversion;
        }

        $key = 'secretary_version_' . date('Y_m_d');
        $cache = Factory::getCache('com_secretary', '');

        $cache->setCaching(1);

        self::$lastversion = $cache->get($key);

        if (self::$lastversion === false)
        {
            self::$lastversion = self::fetchLatestVersion();
            $cache->store(self::$lastversion, $key, 'com_secretary');
        }

        return self::$lastversion;
    }

    /**
     * Reads the latest version from the update feed
     *
     * @return string latest version, empty when the feed cannot be read
     */
    private static function fetchLatestVersion()
    {
        $errors = libxml_use_internal_errors(true);

        try
        {
            $http = (new \Joomla\Http\HttpFactory)->getHttp();
            $response = $http->get('https://raw.githubusercontent.com/schefa/Secretary/refs/heads/master/secretary.xml', array(), 3);
            $xml = $response->getStatusCode() === 200 ? simplexml_load_string((string) $response->getBody()) : false;

            return $xml ? (string) $xml->update->version : '';
        }
        catch (\Exception $e)
        {
            return '';
        }
        finally
        {
            libxml_clear_errors();
            libxml_use_internal_errors($errors);
        }
    }

    /**
     * Translates the name of a view into the singular section title (e.g. documents => document)
     * Useful for ACL 
     * 
     * @param string $view
     * @return string section
     */
    public static function getSingularSection($view)
    {
        $result = NULL;
        
        if (isset($view))
			{
            if (isset(self::$sections[(string) $view]))
				{
                $result = $view;
            }
            elseif ($key = array_search($view, self::$sections))
				{
                $result = $key;
            }
        }
        
        return $result;
    }

    /**
     * Loads PHP Classes
     * 
     * @param string $folder name of the folder where the files are
     */
    public static function loadFunctionsFromFolder($folder)
    {

        if (is_dir($folder) && $handle = opendir($folder))
			{
            while (false !== ($entry = readdir($handle)))
				{
                if ($entry != "." && $entry != ".." && strpos($entry, '.php') !== false)
					{
                    require_once $folder . $entry;
                }
            }
            closedir($handle);
        }
    }
}
