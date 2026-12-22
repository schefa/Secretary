<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

class SecretaryTableTemplate extends \Joomla\CMS\Table\Table
{
	use \Secretary\TableAssets;

    /**
     * Class constructor
     *
     * @param mixed $db
     */
    public function __construct(&$db)
    {
        parent::__construct('#__secretary_templates', 'id', $db);
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::bind()
     */
    public function bind($array, $ignore = '')
    {
        if (!\Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary.template.' . $array['id']))
		{
            $actions = \Joomla\CMS\Access\Access::getActionsFromFile(JPATH_ADMINISTRATOR . '/components/com_secretary/access.xml', "/access/section[@name='template']/");
            $default_actions = \Joomla\CMS\Access\Access::getAssetRules('com_secretary.template.' . $array['id'])->getData();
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
        //If there is an ordering column and this is a new row then get the next ordering value
        if (property_exists($this, 'ordering') && $this->id == 0)
		{
            $this->ordering = self::getNextOrder();
        }

        // A translation is one of a template that is no translation itself,
        // and a template with translations is no translation: a template and
        // its translations are then found from any of them.
        $this->translation_of = (int) $this->translation_of;

        if ($this->translation_of > 0)
        {
            $original = \Secretary\Helpers\Templates::getTemplate($this->translation_of);

            if ($this->translation_of === (int) $this->id || empty($original) || (int) $original->translation_of > 0
                || ($this->id > 0 && \Secretary\Helpers\Templates::hasTranslations($this->id)))
            {
                $this->setError(\Joomla\CMS\Language\Text::_('COM_SECRETARY_TEMPLATE_TRANSLATION_OF_INVALID'));

                return false;
            }
        }

        return parent::check();
    }

    /**
     * The translations of a deleted template stay translations of one
     * another: the first of them takes its place.
     *
     * @param   integer  $id  The deleted template
     */
    protected function keepTranslationsTogether($id)
    {
        $db = $this->getDbo();
        $first = (int) $db->setQuery($db->getQuery(true)
            ->select('MIN(' . $db->quoteName('id') . ')')
            ->from($db->quoteName($this->_tbl))
            ->where($db->quoteName('translation_of') . ' = ' . (int) $id))->loadResult();

        if ($first < 1)
        {
            return;
        }

        $db->setQuery($db->getQuery(true)
            ->update($db->quoteName($this->_tbl))
            ->set($db->quoteName('translation_of') . ' = CASE WHEN ' . $db->quoteName('id') . ' = ' . $first . ' THEN 0 ELSE ' . $first . ' END')
            ->where($db->quoteName('translation_of') . ' = ' . (int) $id))->execute();
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::_getAssetName()
     */
    protected function _getAssetName()
    {
        $k = $this->_tbl_key;
        
        return 'com_secretary.template.' . (int) $this->$k;
    }

    /**
     * {@inheritDoc}
     * @see \Joomla\CMS\Table\Table::_getAssetParentId()
     */
    protected function _getAssetParentId(?\Joomla\CMS\Table\Table $table = null, $id = null)
    {
        // Created in its place if missing, never null: Joomla would file the
        // asset at the top of the tree.
        return \Secretary\Assets::sectionId('template');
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
        $id = (int) $this->id;
        $result = parent::delete($pk);
        
        if ($result)
		{
            \Secretary\Helpers\Activity::set('templates', 'deleted', $this->catid, $pk);
            $this->keepTranslationsTogether($id);
        }
        
        return $result;
    }
}
