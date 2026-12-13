<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

class SecretaryTableTime extends \Joomla\CMS\Table\Table
{
	use \Secretary\TableAssets;
	use \Secretary\TableDates;


    /**
     * Class constructor
     *
     * @param mixed $db
     */
    public function __construct(&$db)
    {
        parent::__construct('#__secretary_times', 'id', $db);
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::bind()
     */
    public function bind($array, $ignore = '')
    {
        if (!\Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary.time.' . $array['id']))
		{
            $actions = \Joomla\CMS\Access\Access::getActionsFromFile(JPATH_ADMINISTRATOR . '/components/com_secretary/access.xml', "/access/section[@name='time']/");
            $default_actions = \Joomla\CMS\Access\Access::getAssetRules('com_secretary.time.' . $array['id'])->getData();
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
     * @see \Joomla\CMS\Table\Table::check()
     */
    public function check()
    {

        // A new row without an ordering goes last. The model already orders
        // new rows within their extension, which this must not override.
        if (property_exists($this, 'ordering') && $this->id == 0 && (int) $this->ordering <= 0)
		{
            $this->ordering = self::getNextOrder();
        }

        return parent::check();
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::_getAssetName()
     */
    protected function _getAssetName()
    {
        $k = $this->_tbl_key;
        
        return 'com_secretary.time.' . (int) $this->$k;
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::_getAssetParentId()
     */
    protected function _getAssetParentId(\Joomla\CMS\Table\Table $table = null, $id = null)
    {
        $asset = self::getInstance('Asset');
        $asset->loadByName('com_secretary.time');
        
        return $asset->id;
    }

    /**
     * Delete and save activity
     *
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::delete()
     */
    public function delete($pk = null)
    {
        $this->load($pk);

        if ($this->extension == 'projects')
		{
            // Update Level of pk
            $query = $this->_db->getQuery(true);
            $query->delete('#__secretary_tasks')
                ->where($this->_db->qn('projectID') . ' = ' . (int) $this->id);
            $this->_db->setQuery($query);

            // If there is an update failure, return false to break out of the recursion.
            if (!$this->_db->execute())
			{
                return false;
            }
        }

        $result = parent::delete($pk);
        
        if ($result)
		{
            \Secretary\Helpers\Activity::set('times', 'deleted', $this->catid, $pk);
        }
        
        return $result;
    }
}
