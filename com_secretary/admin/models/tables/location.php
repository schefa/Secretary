<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

class SecretaryTableLocation extends \Joomla\CMS\Table\Table
{
	use \Secretary\TableAssets;

    /**
     * Class constructor
     *
     * @param mixed $db
     */
    public function __construct(&$db)
    {
        parent::__construct('#__secretary_locations', 'id', $db);
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::bind()
     */
    public function bind($array, $ignore = '')
    {
        if (!\Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary.location.' . $array['id']))
		{
            $actions = \Joomla\CMS\Access\Access::getActionsFromFile(JPATH_ADMINISTRATOR . '/components/com_secretary/access.xml', "/access/section[@name='location']/");
            $default_actions = \Joomla\CMS\Access\Access::getAssetRules('com_secretary.location.' . $array['id'])->getData();
            $array_jaccess = array();
            
            foreach ($actions as $action)
			{
                if (isset($default_actions[$action->name]))
                {
                    $array_jaccess[$action->name] = $default_actions[$action->name];
                }
            }
            $array['rules'] = $array_jaccess;
        }


        if (isset($array['rules']) && is_array($array['rules']))
		{
            $array['rules'] = \Secretary\Helpers\Access::JAccessRulestoArray($array['rules']);
            $this->setRules($array['rules']);
        }

        return parent::bind($array, $ignore);
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::_getAssetName()
     */
    protected function _getAssetName()
    {
        $k = $this->_tbl_key;
        
        return 'com_secretary.location.' . (int) $this->$k;
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::_getAssetParentId()
     */
    protected function _getAssetParentId(?\Joomla\CMS\Table\Table $table = null, $id = null)
    {
        // Created in its place if missing, never null: Joomla would file the
        // asset at the top of the tree.
        return \Secretary\Assets::sectionId('location');
    }

    /** 
     * Method to delete and save the activity
     * 
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::delete()
     */
    public function delete($pk = null)
    {
        $this->load($pk);
        $result = parent::delete($pk);
        
        if ($result)
		{
            \Secretary\Helpers\Activity::set('locations', 'deleted', $this->catid, $pk);
        }
        
        return $result;
    }

    /**
     * Validation check for input data
     * 
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::check()
     */
    public function check()
    {
        // No Title
        if (empty($this->title))
		{
            $errTitle = \Joomla\CMS\Language\Text::_('COM_SECRETARY_TITLE');
            $this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', $errTitle));
            
            return false;
        }

        return true;
    }
}
