<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

defined('_JEXEC') or die;

/**
 * Number formats of categories. A category's "Number" field, e.g.
 * "RE-{CNT start=101}", gives the documents and contacts created in it their
 * number: the counter goes where {CNT} stands.
 *
 * The counter continues after the highest one used by a number of the same
 * format in the category, and starts at `start` (default 1). Numbers of
 * another format - typed by hand, moved in from another category, or from
 * before the format changed - do not count, so a category switched from
 * "2026-{CNT}" to "2027-{CNT}" starts again at 2027-1.
 */
class Numbering
{
	/**
	 * The counter placeholder; the group holds its settings, e.g. " start=101".
	 */
	const PLACEHOLDER = '#\{CNT([^}]*)\}#i';

	/**
	 * The column that holds the number, per table.
	 */
	const COLUMNS = array('documents' => 'nr', 'subjects' => 'number');

	/**
	 * The next number for a new entry of a category.
	 *
	 * @param string $table  documents or subjects
	 * @param int    $catid  the category
	 * @param string $format the category's number format
	 *
	 * @return string
	 */
	public static function forCategory($table, $catid, $format)
	{
		if (!isset(self::COLUMNS[$table]))
		{
			throw new \InvalidArgumentException('No number column in table ' . $table);
		}

		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true)
			->select($db->qn(self::COLUMNS[$table]))
			->from($db->qn('#__secretary_' . $table))
			->where($db->qn('business') . ' = ' . (int) $business['id'])
			->where($db->qn('catid') . ' = ' . (int) $catid);
		$db->setQuery($query);

		// Numbers are stored HTML-encoded (R&amp;D-1, &Auml;-1); the format is not.
		$existing = array_map(
			function ($number) {
				return \Secretary\Utilities::cleaner($number, true);
			},
			$db->loadColumn()
		);

		return self::next($format, $existing);
	}

	/**
	 * The next number of a format, given the numbers already taken.
	 *
	 * @param string   $format   number format, e.g. "RE-{CNT start=101}"
	 * @param string[] $existing numbers already used in the category
	 *
	 * @return string the format with its counter filled in
	 */
	public static function next($format, array $existing)
	{
		$format = (string) $format;

		// A bare number is the start of a plain counter: "101" numbers 101, 102, ...
		if (ctype_digit($format))
		{
			$format = '{CNT start=' . $format . '}';
		}

		if (!preg_match(self::PLACEHOLDER, $format, $placeholder))
		{
			return $format;
		}

		// At least 1: the sample data ships "{CNT start=0}" from when start was
		// added to the count of entries, and it means a first number of 1.
		$counter = preg_match('#\bstart\s*=\s*(\d+)#i', $placeholder[1], $start) ? max(1, (int) $start[1]) : 1;

		// The format as a pattern, its first {CNT} as the captured counter.
		// Case-insensitive, umlauts included, as the database compares the numbers.
		$parts = array_map(
			function ($part) {
				return preg_quote($part, '#');
			},
			preg_split(self::PLACEHOLDER, $format)
		);
		$pattern = '#^' . implode('(\d+)', $parts) . '$#iu';

		foreach ($existing as $number)
		{
			if (preg_match($pattern, trim((string) $number), $match))
			{
				$counter = max($counter, (int) $match[1] + 1);
			}
		}

		return preg_replace(self::PLACEHOLDER, (string) $counter, $format);
	}
}
