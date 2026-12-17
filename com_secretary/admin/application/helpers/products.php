<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

use stdClass;

defined('_JEXEC') or die;

abstract class Products
{

	public static $selectedColumns = array(
		'id' => false,
		'nr' => false,
		'category' => false,
		'location' => false,
		'year' => false,
		'entity' => false,
		'taxRate' => false,
		'quantityMin' => false,
		'quantityMax' => false,
		'priceCost' => true,
		'quantityBought' => true,
		'totalBought' => true,
		'priceSale' => true,
		'quantity' => true,
		'total' => true,
	);

	/**
	 * A line item's net amount, which the counting adds to its product: the
	 * line's total, less its tax where the document's prices include it.
	 *
	 * @param   array    $product  Line item (total, taxRate)
	 * @param   integer  $taxtype  The document's TaxCalc::TAX_* type
	 *
	 * @return  float
	 */
	public static function lineSubtotal(array $product, $taxtype)
	{
		$total = floatval($product['total'] ?? 0);
		$rate  = max(0, floatval($product['taxRate'] ?? 0));

		return ((int) $taxtype === TaxCalc::TAX_INCLUSIVE) ? $total / (1 + $rate / 100) : $total;
	}

	/**
	 * Counts documents anew: their stored lines replace what the products
	 * hold of them.
	 *
	 * @param   array  $documents_pks  Documents of the active business; empty for all of them
	 *
	 * @return  array  Titles of the products counted
	 */
	public static function updateProducts($documents_pks)
	{
		$ids = \Secretary\Database::ids($documents_pks);

		// Without ids every document is processed; ids that are all invalid
		// must not fall through to that.
		if (!empty($documents_pks) && empty($ids))
		{
			return array();
		}

		return self::inTransaction(function () use ($ids) {
			self::separateEntries($ids);

			$result = array();

			foreach (self::loadDocuments($ids) as $document)
			{
				$result = array_merge($result, self::countDocument($document));
			}

			return array_unique($result);
		});
	}

	/**
	 * Counts all or nothing: a document is taken out of the products before
	 * it is counted again, and an error in between would lose it.
	 *
	 * @param   callable  $work
	 *
	 * @return  mixed  What it returns
	 */
	private static function inTransaction(callable $work)
	{
		$db = \Secretary\Database::getDBO();
		$db->transactionStart();

		try
		{
			$result = $work();
			$db->transactionCommit();

			return $result;
		}
		catch (\Throwable $e)
		{
			$db->transactionRollback();

			throw $e;
		}
	}

	/**
	 * Gives every document a createdEntry of its own, and its counting with it.
	 *
	 * The counting keys a document's lines by its createdEntry. Documents made
	 * in the same second, as copies were before Secretary 4.5.0, share one and
	 * replaced each other's counting. The oldest keeps it, the others get the
	 * next free ones, and all of them are counted anew. Documents without any
	 * get one of their date.
	 *
	 * @param   array  $ids  Documents of the active business
	 *
	 * @return  void
	 */
	public static function separateDocuments(array $ids)
	{
		$ids = \Secretary\Database::ids($ids);

		if (!empty($ids))
		{
			self::inTransaction(function () use ($ids) {
				self::separateEntries($ids);
			});
		}
	}

	/**
	 * See separateDocuments().
	 *
	 * @param   array  $ids  Documents of the active business; empty for all of them
	 *
	 * @return  void
	 */
	private static function separateEntries(array $ids)
	{
		$db      = \Secretary\Database::getDBO();
		$entries = array();

		foreach (self::loadDocuments($ids) as $document)
		{
			if ((int) $document->createdEntry > 0)
			{
				$entries[] = (int) $document->createdEntry;
				continue;
			}

			self::setCreatedEntry($document, (int) strtotime((string) $document->created));
			self::countDocument($document);
		}

		if (empty($entries))
		{
			return;
		}

		$query = $db->getQuery(true)
			->select($db->qn('createdEntry'))
			->from($db->qn('#__secretary_documents'))
			->whereIn($db->qn('createdEntry'), array_values(array_unique($entries)))
			->group($db->qn('createdEntry'))
			->having('COUNT(*) > 1');

		foreach ($db->setQuery($query)->loadColumn() as $entry)
		{
			// The oldest of all businesses, as the keys are free in all of them
			$query = $db->getQuery(true)
				->select('MIN(' . $db->qn('id') . ')')
				->from($db->qn('#__secretary_documents'))
				->where($db->qn('createdEntry') . ' = ' . (int) $entry);
			$oldest = (int) $db->setQuery($query)->loadResult();

			self::deleteOldProducts($entry);

			foreach (self::loadDocuments(array(), (int) $entry) as $document)
			{
				if ((int) $document->id !== $oldest)
				{
					self::setCreatedEntry($document, (int) $entry);
				}

				self::countDocument($document);
			}
		}
	}

	/**
	 * Documents of the active business with what the counting needs.
	 *
	 * @param   array         $ids    Document ids; empty for all
	 * @param   integer|null  $entry  Only those with this createdEntry
	 *
	 * @return  \stdClass[]
	 */
	private static function loadDocuments(array $ids, $entry = null)
	{
		$db       = \Secretary\Database::getDBO();
		$business = \Secretary\Application::company();
		$query    = $db->getQuery(true)
			->select($db->qn(array('id', 'createdEntry', 'created', 'catid', 'items', 'taxtype', 'fields')))
			->from($db->qn('#__secretary_documents'))
			// The products counted are the active business's, so the documents are too.
			->where($db->qn('business') . ' = ' . (int) ($business['id'] ?? 0))
			->order($db->qn('id'));

		if (!empty($ids))
		{
			$query->whereIn($db->qn('id'), $ids);
		}

		if ($entry !== null)
		{
			$query->where($db->qn('createdEntry') . ' = ' . (int) $entry);
		}

		return $db->setQuery($query)->loadObjectList();
	}

	/**
	 * Stores the first free createdEntry from a time on for a document.
	 *
	 * @param   \stdClass  $document  From loadDocuments()
	 * @param   integer    $wanted    Unix time
	 *
	 * @return  void
	 */
	private static function setCreatedEntry($document, $wanted)
	{
		$db = \Secretary\Database::getDBO();
		$document->createdEntry = Documents::freeCreatedEntry($wanted);

		$query = $db->getQuery(true)
			->update($db->qn('#__secretary_documents'))
			->set($db->qn('createdEntry') . ' = ' . (int) $document->createdEntry)
			->where($db->qn('id') . ' = ' . (int) $document->id);
		$db->setQuery($query)->execute();
	}

	/**
	 * Replaces what the products hold of a document by its stored lines.
	 *
	 * @param   \stdClass  $document  From loadDocuments()
	 *
	 * @return  array  Titles of the products counted
	 */
	private static function countDocument($document)
	{
		$result = array();
		$fields = json_decode((string) $document->fields, true);

		// A document that does not say what it counts as is left alone
		if (!isset($fields['pUsage']) || (int) $document->catid < 1)
		{
			return $result;
		}

		$usage = (int) $fields['pUsage'];
		self::deleteOldProducts($document->createdEntry, $usage);

		if ($usage !== 1 && $usage !== 2)
		{
			return $result;
		}

		foreach (json_decode((string) $document->items, true) ?: array() as $position => $product)
		{
			// Another document in a line counts its products itself
			if (!empty($product['id']))
			{
				continue;
			}

			// Older lines lack some of these, or have an empty quantity or price
			foreach (array('quantity', 'price', 'total', 'taxRate') as $number)
			{
				$product[$number] = (float) ($product[$number] ?? 0);
			}

			// string are escaped in items. Re-escape to add new products correctly
			foreach (array('title', 'description', 'pno', 'entity') as $text)
			{
				$product[$text] = \Secretary\Utilities::cleaner((string) ($product[$text] ?? ''), true);
			}

			if ($product['total'] == 0)
			{
				$product['total'] = $product['quantity'] * $product['price'];
			}

			$product['taxRate'] = max(0, $product['taxRate']);
			$product['subtotal'] = self::lineSubtotal($product, $document->taxtype);

			if (self::addNewProduct((int) $document->createdEntry, $position, $document->catid, $product, $usage) !== false)
			{
				$result[] = $product['title'];
			}
		}

		return $result;
	}

	/**
	 * Takes a document out of a product's history.
	 *
	 * The history is a list of entries, the newest first:
	 * [{"<createdEntry of the document>": [line, quantity, price, net amount, catid, usage]}]
	 *
	 * @param   array    $history  Decoded history; older ones have gaps in their keys
	 * @param   integer  $entry    createdEntry of the document
	 * @param   integer  $usage    Usage of lines stored without one
	 *
	 * @return  array  The history left, and what the document had added to it
	 *                 per usage: array(1 => array(quantity, amount), 2 => ...)
	 */
	public static function removeFromHistory(array $history, $entry, $usage = 1)
	{
		$entry = (int) $entry;
		$left  = array();
		$added = array(1 => array(0.0, 0.0), 2 => array(0.0, 0.0));

		foreach ($history as $lines)
		{
			if (isset($lines[$entry]))
			{
				$line = $lines[$entry];
				$type = ((int) ($line[5] ?? $usage) === 2) ? 2 : 1;
				$added[$type][0] += (float) ($line[1] ?? 0);
				$added[$type][1] += (float) ($line[3] ?? 0);
				unset($lines[$entry]);
			}

			if (!empty($lines))
			{
				$left[] = $lines;
			}
		}

		return array($left, $added);
	}

	/**
	 * Takes a document out of the products of the active business.
	 *
	 * @param   integer  $document_timestamp  createdEntry of the document
	 * @param   integer  $product_usage       Usage of lines stored without one
	 *
	 * @return  void
	 */
	public static function deleteOldProducts($document_timestamp, $product_usage = 1)
	{
		$document_timestamp = (int) $document_timestamp;

		if ($document_timestamp < 1)
		{
			return;
		}

		// By the document, not by titles: a line renamed since would stay counted.
		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);
		$query->select($db->qn(array('id', 'items', 'history')));
		$query->from($db->qn("#__secretary_products"));
		// no better solution as over an extra field
		$query->where($db->qn('business') . ' = ' . (int) $business['id']);
		$query->where($db->qn('year') . ' = ' . (int) date('Y', $document_timestamp));
		$query->where($db->qn('items') . ' LIKE ' . $db->quote('%' . $document_timestamp . '%'));
		$db->setQuery($query);

		foreach ($db->loadObjectList() as $product)
		{
			[$history, $added] = self::removeFromHistory(json_decode((string) $product->history, true) ?: array(), $document_timestamp, $product_usage);
			$items = array_values(array_diff(json_decode((string) $product->items, true) ?: array(), array($document_timestamp)));

			$query = $db->getQuery(true)
				->update($db->qn('#__secretary_products'))
				->set($db->qn('items') . ' = ' . $db->quote(json_encode($items)))
				->set($db->qn('history') . ' = ' . $db->quote(json_encode($history)))
				->where($db->qn('id') . ' = ' . (int) $product->id);

			foreach (array('quantity' => $added[1][0], 'total' => $added[1][1], 'quantityBought' => $added[2][0], 'totalBought' => $added[2][1]) as $column => $amount)
			{
				if ($amount != 0)
				{
					$query->set($db->qn($column) . ' = COALESCE(' . $db->qn($column) . ', 0) - ' . $amount);
				}
			}

			$db->setQuery($query)->execute();
		}
	}

	/**
	 * Creates new product in table
	 * 
	 * @param int $ptimestamp
	 * @param int $position
	 * @param int $pcatid
	 * @param array $product
	 * @param int $product_usage
	 * @return number|number|mixed
	 */
	public static function addNewProduct($ptimestamp, $position, $pcatid, $product, $product_usage)
	{
		$return = false;

		if (empty($product['title']))
		{
			return $return;
		}

		$business = \Secretary\Application::company();
		$user = \Secretary\Joomla::getUser();

		$input = array($ptimestamp => array($position, $product['quantity'], $product['price'], $product['subtotal'], $pcatid, (int) $product_usage));
		$items = array($ptimestamp);
		$ptotal = $product['subtotal'];

		// test if Exists
		$db = \Secretary\Database::getDBO();
		$query = $db->getQuery(true);
		$query->select("*")
			->from($db->qn("#__secretary_products"))
			->where($db->qn('title') . ' LIKE ' . $db->quote($db->escape(\Secretary\Utilities::cleaner($product['title']), true), false))
			->where($db->qn("year") . " = " . date('Y', $ptimestamp))
			->where($db->qn("business") . '=' . intval($business['id']));
		$db->setQuery($query);
		$item = $db->loadObject();

		$product['title'] = \Secretary\Utilities::cleaner($product['title']);
		$product['description'] = \Secretary\Utilities::cleaner($product['description']);
		$product['pno'] = htmlentities($product['pno']);
		$product['entity'] = htmlentities($product['entity']);
		$product['quantity'] = floatval($product['quantity']);
		$product['price'] = floatval($product['price']);
		$product['taxRate'] = floatval($product['taxRate']);
		$product['total'] = floatval($product['total']);

		// Update
		if (!empty($item))
		{
			// alter Strings mit veralteten Daten
			$oldhistory = json_decode($item->history, true);
			array_unshift($oldhistory, $input);

			$oldItems = json_decode($item->items, true);
			$oldItems = array_merge($oldItems, $items);
			$oldItems = array_unique($oldItems);

			$total = 0;
			$totalBought = 0;
			
            foreach ($oldhistory as $i)
			{
				foreach ($i as $v)
				{
					if (!isset($v[5]))
					{
						continue;
					}
					
                    if (intval($v[5]) === 2)
					{
						$totalBought += $v[3];
					}
                    else
					{
						$total += $v[3];
					}
                }
			}

			$query = $db->getQuery(true);
			$query->update("#__secretary_products");
			$query->set($db->qn("business") . '=' . intval($business['id']));
			$query->set($db->qn("entity") . '=' . $db->quote($product['entity']));
			$query->set($db->qn("nr") . '=' . $db->quote($product['pno']));
			$query->set($db->qn("taxRate") . '=' . (float) $product['taxRate']);
			$query->set($db->qn("history") . '=' . $db->quote(json_encode($oldhistory)));
			$query->set($db->qn("items") . '=' . $db->quote(json_encode($oldItems)));
			$query->set($db->qn("total") . '=' . (float) $total);
			$query->set($db->qn("totalBought") . '=' . (float) $totalBought);

			if ($product_usage == 1)
			{
				if (($item->priceSale == 0) && ($product['price'] > 0))
				{
					$query->set($db->qn("priceSale") . '=' . floatval($product['price']));
				}

				if (!empty($product['quantity']) || ($product['quantity'] != 0))
				{
					$query->set($db->qn("quantity") . ' = COALESCE(' . $db->qn("quantity") . ', 0) + ' . (float) $product['quantity']);
				}
			}
            elseif ($product_usage == 2)
			{
				if (($item->priceCost == 0) && ($product['price'] > 0))
				{
					$query->set($db->qn("priceCost") . '=' . floatval($product['price']));
                }

				if (!empty($product['quantity']) || ($product['quantity'] != 0))
				{
					$query->set($db->qn("quantityBought") . ' = COALESCE(' . $db->qn("quantityBought") . ', 0) + ' . (float) $product['quantity']);
                }
			}

			$query->where("id=" . (int) $item->id);
			$db->setQuery($query);
			$return = $db->execute();

			// Activity
			\Secretary\Helpers\Activity::set('products', 'edited', $item->catid, $item->id);
		}
        else
		{
			// Net, as the products show it; a line may have a price and no quantity
			$unitPrice = ($product['quantity'] != 0) ? $ptotal / $product['quantity'] : $product['price'];

			// Insert
			$object = new stdClass;

			// Must be a valid primary key value.
			$object->business = $db->escape($business['id']);
			$object->catid = intval($pcatid);
			$object->title = $product['title'];
			$object->description = $product['description'];
			$object->created_by = $user->id;
			$object->entity = \Secretary\Utilities::cleaner($product['entity']);
			$object->nr = \Secretary\Utilities::cleaner($product['pno']);
			$object->taxRate = $db->escape($product['taxRate']);
			$object->year = date('Y', $ptimestamp);
			$object->items = json_encode($items);
			$object->history = json_encode(array($input));

			if ($product_usage == 1)
			{
				if (!empty($product['price']) || ($product['price'] != 0))
				{
					$object->priceSale = $db->escape($unitPrice);
				}
				
                if (!empty($product['quantity']) || ($product['quantity'] != 0))
				{
					$object->quantity = $db->escape($product['quantity']);
				}
				
                if (!empty($ptotal) || ($ptotal != 0))
				{
					$object->total = $db->escape($ptotal);
				}
            }
            elseif ($product_usage == 2)
			{
                if (!empty($product['price']) || ($product['price'] != 0))
				{
					$object->priceCost = $db->escape($unitPrice);
                }
				
                if (!empty($product['quantity']) || ($product['quantity'] != 0))
				{
					$object->quantityBought = $db->escape($product['quantity']);
                }
				
                if (!empty($ptotal) || ($ptotal != 0))
				{
					$object->totalBought = $db->escape($ptotal);
                }
            }

			$return = $db->insertObject('#__secretary_products', $object);

			// Activity
            if ($return)
			{
                \Secretary\Helpers\Activity::set('products', 'created', 0, $db->insertid());
            }
		}

		return $return;
	}

	/**
	 * Products search
	 * 
	 * @param string $search
	 * @param number $pUsage
	 * @return string JSON result
	 */
	public static function search($search, $pUsage = 1)
	{
		$json = array();

		if (!isset($search) || strlen($search) <= 2)
		{
			exit;
		}

		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();
		$searchValue = $db->quote('%' . str_replace("%", "", \Secretary\Utilities::cleaner($search)) . '%');

		$query = $db->getQuery(true);
		$query->select($db->qn(array("id", "nr", "title", "description", "taxRate", "priceSale", "priceCost", "total", "quantity", "created_by")));
		$query->from($db->qn("#__secretary_products"));
		$query->where($db->qn("business") . '=' . intval($business['id']));
		// Parenthesised as a whole, or the business condition bound only to
		// the title match.
		$query->where('(title LIKE ' . $searchValue . ' OR description LIKE ' . $searchValue . ')');
		$query->order('CHAR_LENGTH(history) DESC');

		// Filtered per item like the products list: the purchase price is
		// part of the answer.
		foreach (\Secretary\Helpers\Access::loadVisible($query, 'product') as $result)
		{
			$price = ($pUsage == 2) ? $result->priceCost : $result->priceSale;

			$json[] = array(
				'id'          => $result->id,
				'value'       => \Secretary\Utilities::cleaner($result->title, true),
				'description' => \Secretary\Utilities::cleaner($result->description, true),
				'pno'         => $result->nr,
				'taxRate'     => $result->taxRate,
				'price'       => round(floatval($price), 2),
			);
		}

		flush();

		return json_encode($json);
	}
}