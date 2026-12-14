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
    protected function _getAssetParentId(?\Joomla\CMS\Table\Table $table = null, $id = null)
    {
        // Created in its place if missing, never null: Joomla would file the
        // asset at the top of the tree.
        return \Secretary\Assets::sectionId('time');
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
            // The project's tasks go with it, and so do their assets (their
            // permissions), through the asset table so the tree stays intact.
            $taskIds = $this->_db->setQuery(
                $this->_db->getQuery(true)
                    ->select($this->_db->qn('id'))
                    ->from($this->_db->qn('#__secretary_tasks'))
                    ->where($this->_db->qn('projectID') . ' = ' . (int) $this->id)
            )->loadColumn();

            foreach ($taskIds as $taskId)
			{
                $asset = new \Joomla\CMS\Table\Asset($this->_db, $this->getDispatcher());

                if ($asset->loadByName('com_secretary.task.' . (int) $taskId) && !$asset->delete())
				{
                    $this->setError($asset->getError());

                    return false;
                }
            }

            if (!empty($taskIds))
			{
                $this->_db->setQuery(
                    $this->_db->getQuery(true)
                        ->delete($this->_db->qn('#__secretary_tasks'))
                        ->whereIn($this->_db->qn('id'), array_map('intval', $taskIds))
                )->execute();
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
