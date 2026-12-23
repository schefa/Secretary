<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\HTML;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Pagination\Pagination as JoomlaPagination;

// No direct access
defined('_JEXEC') or die;

class Pagination
{
	/**
	 * Which entries of a list are shown, and the links to its other pages
	 *
	 * In the backend a link submits the list's form, which carries its filters;
	 * on the website it is an address of its own.
	 *
	 * @param   JoomlaPagination  $pagination  The list's pagination
	 *
	 * @return  string
	 */
	public static function footer(JoomlaPagination $pagination)
	{
		$field   = $pagination->prefix . 'limitstart';
		$isAdmin = \Secretary\Joomla::getApplication()->isClient('administrator');

		// A page without a first entry is none to go to
		$attributes = function ($page) use ($field, $isAdmin)
		{
			if ($page->base === null)
			{
				return array();
			}

			return $isAdmin
				? array('href' => '#', 'onclick' => 'document.adminForm.' . $field . '.value=' . (int) $page->base . '; Joomla.submitform();return false;')
				: array('href' => $page->link);
		};

		$links = array();

		if ($pagination->pagesTotal > 1)
		{
			$pages = $pagination->getData();

			$links[] = self::step('start', $attributes($pages->start));
			$links[] = self::step('previous', $attributes($pages->previous));

			foreach ($pages->pages as $number => $page)
			{
				$links[] = $page->active
					? self::link($number, Text::sprintf('JLIB_HTML_PAGE_CURRENT', $number), array('aria-current' => 'page'))
					: self::link($number, Text::sprintf('JLIB_HTML_GOTO_PAGE', $number), $attributes($page));
			}

			$links[] = self::step('next', $attributes($pages->next));
			$links[] = self::step('end', $attributes($pages->end));
		}

		return self::render($pagination->limitstart, $pagination->limit, $pagination->total, $links)
			. '<input type="hidden" name="' . $field . '" value="' . (int) $pagination->limitstart . '" />';
	}

	/**
	 * The link to the first, the previous, the next or the last page
	 *
	 * @param   string  $step        start, previous, next or end
	 * @param   array   $attributes  The link's attributes, none when there is no such page
	 *
	 * @return  string
	 */
	public static function step($step, array $attributes)
	{
		$isBack = in_array($step, array('start', 'previous'), true);
		$icon   = 'fa-angle-' . (in_array($step, array('start', 'end'), true) ? 'double-' : '')
			. ($isBack !== Factory::getApplication()->getLanguage()->isRtl() ? 'left' : 'right');

		return self::link('<span class="fa ' . $icon . '" aria-hidden="true"></span>', Text::_('JLIB_HTML_GOTO_POSITION_' . strtoupper($step)), $attributes);
	}

	/**
	 * @param   int    $start  The first entry shown, counted from 0
	 * @param   int    $limit  How many entries a page shows
	 * @param   int    $total  How many there are
	 * @param   array  $links  The links to the pages, none when all are shown
	 *
	 * @return  string
	 */
	public static function render($start, $limit, $total, array $links)
	{
		$first = $total ? $start + 1 : 0;
		$last  = min($start + $limit, $total);

		return '<nav class="secretary-pagination" aria-label="' . Text::_('JLIB_HTML_PAGINATION') . '">'
			. '<div class="secretary-pagination-counter">' . Text::sprintf('JLIB_HTML_PAGINATION_NUMBERS', $first, $last, $total) . '</div>'
			. ($links ? '<ul>' . implode('', $links) . '</ul>' : '')
			. '</nav>';
	}

	/**
	 * @param   string|int  $content     The page's number or an icon
	 * @param   string      $label       Where the link leads to
	 * @param   array       $attributes  The link's attributes, none when it leads nowhere
	 *
	 * @return  string
	 */
	private static function link($content, $label, array $attributes)
	{
		$tag  = isset($attributes['href']) ? 'a' : 'span';
		$html = '';

		$attributes += $attributes ? array('aria-label' => $label) : array('aria-hidden' => 'true');

		foreach ($attributes as $name => $value)
		{
			// Joomla's addresses are escaped already
			$html .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8', false) . '"';
		}

		return '<li><' . $tag . ' class="secretary-pagination-link"' . $html . '>' . $content . '</' . $tag . '></li>';
	}
}
