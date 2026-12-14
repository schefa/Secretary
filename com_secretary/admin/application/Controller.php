<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

defined('_JEXEC') or die;

require_once SECRETARY_ADMIN_PATH . '/application/ControllerAdmin.php';

class Controller
{
    /**
     * Releases the edit locks on the given rows.
     *
     * The list controllers run this for any frontend user with core.show on
     * the section, so it decides itself which locks the user may release: their
     * own always, others' only on rows they may edit - the same rule the list
     * views follow before they enable the checkin button.
     *
     * @param   string  $table  Secretary table, without prefix
     * @param   mixed   $ids    Row ids as posted
     *
     * @return  integer|boolean  Number of rows released, false without valid ids
     */
    public static function checkin($table, $ids = array())
    {
        // only secretary table
        if (!in_array($table, Database::$secretary_tables))
		{
            throw new Exception('Query failure: ' . $table);
        }

        $section = Application::getSingularSection($table);
        $ids     = Helpers\Access::idsInActiveBusiness($section, $ids);

        if (empty($ids))
		{
            return false;
        }

        $db      = Database::getDBO();
        $user    = Joomla::getUser();
        $userId  = (int) $user->id;
        $asset   = empty($section) ? 'com_secretary' : 'com_secretary.' . $section;

        $query = $db->getQuery(true);
        $query->update($db->qn('#__secretary_' . $table))
            ->set($db->qn('checked_out') . ' = 0')
            ->set($db->qn('checked_out_time') . ' = ' . $db->quote('0000-00-00 00:00:00'))
            ->whereIn($db->qn('id'), $ids)
            ->where($db->qn('checked_out') . ' > 0');

        if (!$user->authorise('core.admin', 'com_secretary') && !$user->authorise('core.edit', $asset))
		{
            $mine = $db->qn('checked_out') . ' = ' . $userId;

            if ($user->authorise('core.edit.own', $asset) && array_key_exists('created_by', $db->getTableColumns('#__secretary_' . $table)))
			{
                $mine = '(' . $mine . ' OR ' . $db->qn('created_by') . ' = ' . $userId . ')';
            }

            $query->where($mine);
        }

        $db->setQuery($query);
        $db->execute();

        return $db->getAffectedRows();
    }
}