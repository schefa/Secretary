<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

defined('_JEXEC') or die;

class Database
{
    private static $query_result = array();
    private static $objectList = array();
    private static $object = array();
    private static $jdataresult = array();

    private static $joomla_tables = array(
        'assets',
        'users'
    );

    public static $secretary_tables = array(
        'activities',
        'businesses',
        'currencies',
        'documents',
        'entities',
        'fields',
        'folders',
        'locations',
        'messages',
        'products',
        'repetition',
        'settings',
        'status',
        'subjects',
        'tasks',
        'templates',
        'times',
        'uploads'
    );

    /**
     * Turns request values meant as row ids into integers that are safe in SQL.
     *
     * Every list of ids that reaches a query goes through here (or is bound
     * with whereIn()): the 'array' input filter only casts to an array and
     * leaves its elements as posted, and ArrayHelper::toInteger() returns a
     * new array instead of changing its argument, so neither cleans anything
     * on its own. Non-scalar entries - a nested cid[task][] - are dropped,
     * as are zero, negative and duplicate ids.
     *
     * @param   mixed  $values  A list of ids, or a single id
     *
     * @return  int[]
     */
    public static function ids($values)
    {
        $ids = array();

        foreach ((array) $values as $value)
        {
            if (is_scalar($value) && (int) $value > 0)
            {
                $ids[] = (int) $value;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * The condition of a search: one of the columns contains the term, in
     * either form it can be stored in (Utilities::storedForms()), whatever its
     * case. In parentheses, to stand beside other conditions.
     *
     * @param   string[]  $columns  Columns or expressions, quoted as needed
     * @param   string    $term     The term as typed
     *
     * @return  string
     */
    public static function contains(array $columns, $term)
    {
        $db = self::getDBO();
        $matches = array();

        foreach (Utilities::storedForms(mb_strtolower($term)) as $form)
        {
            $pattern = $db->quote('%' . $db->escape($form, true) . '%', false);

            foreach ($columns as $column)
            {
                $matches[] = 'LOWER(' . $column . ') LIKE ' . $pattern;
            }
        }

        return '(' . implode(' OR ', $matches) . ')';
    }

    /**
     * Database Interface
     */
    public static function getDBO()
    {
        return \Joomla\CMS\Factory::getDbo();
    }

    /**
     * Method to get the Database 
     */
    public static function getDbType()
    {
        return self::getDBO()->name == "postgresql" ? 'postgresql' : 'mysql';
    }

    /**
     * Method to get the tables of Secretary
     */
    public static function getTables($fullTableTitle = false)
    {
        if ($fullTableTitle)
		{
            $names = array();
            $prefix = self::getDbo()->getPrefix();
            
            foreach (self::$secretary_tables as $table)
			{
                $names[] = $prefix . 'secretary_' . $table;
            }
            
            return $names;
        }
        
        return self::$secretary_tables;
    }

    /**
     * SELECT objectlist for secretary tables
     */
    public static function getObjectList($table, $select = array('*'), $where = array(), $order = null)
    {
        // Allow only secretary tables
        if (!in_array($table, self::$secretary_tables))
		{
            throw new \Exception('Table not allowed: ' . $table);
        }

        $db = self::getDBO();
        $query = $db->getQuery(true);

        $key = strtolower($table . '_') . Utilities\Text::alphanumeric($select) . implode('_', $where) . $order;
        $query->select($select);
        $query->from($db->qn('#__secretary_' . $table));

        if (!empty($where) && is_array($where))
		{
            $query->where($where);
        }

        if (!empty($order))
		{
            $query->order($order);
        }

        try
		{
            $db->setQuery($query);
            self::$objectList[$key] = $db->loadObjectList();
        }
        catch (\Exception $ex)
		{
            throw new \Exception($ex->getMessage());
        }

        return self::$objectList[$key];
    }

    /**
     * SELECT query for secretary tables
     */
    public static function getQuery($table, $pk, $where_clause = 'id', $select = '*', $output = 'loadObject', $forceRefresh = false)
    {
        // Allow only secretary tables
        if (!in_array($table, self::$secretary_tables))
		{
            throw new \Exception('Table not allowed: ' . $table);
        }

        // Allow only valid query types
        if (!in_array($output, array('loadObject', 'loadResult', 'loadObjectList', 'loadAssoc', 'loadColumn')))
		{
            throw new \Exception('Not allowed: ' . $output);
        }

        $db = self::getDBO();

        $key = strtolower($table . '_' . $output . '_' . $where_clause . '_' . $pk);

        if (is_array($select))
		{
            for ($i = 0; $i < count($select ?? []); $i++)
            {
                $select[$i] = Utilities\Text::onlyLetters($select[$i], '*');
            }
        }
        else
		{
            $select = $db->escape($select);
            $key .= Utilities\Text::alphanumeric($select);
        }

        if ($forceRefresh || empty(self::$query_result[$key]))
		{
            $where = (is_numeric($pk)) ? intval($pk) : $db->quote($pk);
            $select = (is_array($select)) ? $db->qn($select) : $db->escape($select);
            $where_clause = Utilities\Text::onlyLetters($where_clause, '_');

            $query = $db->getQuery(true);
            $query->select($select);
            $query->from($db->qn('#__secretary_' . $table));
            $query->where($db->qn($where_clause) . '=' . $where);

            try
			{
                $db->setQuery($query);
                self::$query_result[$key] = $db->$output();
            }
            catch (\Exception $ex)
			{
                throw new \Exception($ex->getMessage());
            }
        }

        return self::$query_result[$key];
    }

    /**
     * SELECT query for verified tables
     */
    public static function getJDataResult($table, $pk, $getField, $output = 'loadResult')
    {
        // Allow only secretary tables
        if (!in_array($table, self::$joomla_tables))
		{
            throw new \Exception('Table not allowed: ' . $table);
        }

        // Allow only valid query types
        if (!in_array($output, array('loadObject', 'loadResult')))
		{
            throw new \Exception('Not allowed: ' . $output);
        }

        $key = $table . '_' . $pk . '_' . Utilities\Text::alphanumeric($getField);
        
        if ($pk > 0 && empty(self::$jdataresult[$key]))
		{
            $result = '';

            $db = self::getDBO();
            $query = $db->getQuery(true);

            $query->select($db->qn($getField));
            $query->from($db->qn('#__' . $table));
            $query->where($db->qn('id') . "=" . intval($pk));

            try
			{
                $db->setQuery($query);
                self::$jdataresult[$key] = $db->$output();
            }
            catch (\Exception $exc)
			{
                throw new \Exception($exc->getMessage());
            }
        }
        
        return self::$jdataresult[$key];
    }

    /**
     * INSERT query
     *  
     * @return int|bool inserted id
     */
    public static function insert($table, $columns = array(), $values = array())
    {
        // Allow only secretary tables
        if (!in_array($table, self::$secretary_tables))
		{
            throw new \Exception('Table not allowed: ' . $table);
        }

        $db = self::getDBO();
        $query = $db->getQuery(true);

        $query->insert($db->qn('#__secretary_' . $table));
        $query->columns($db->qn($columns));
        $query->values(implode(',', $values));

        try
		{
            $db->setQuery($query);
            $db->execute();
            
            return $db->insertid();
        }
        catch (\Exception $e)
		{
            throw new \Exception($e->getMessage(), 500);
        }
    }
}