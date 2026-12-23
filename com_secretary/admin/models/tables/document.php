<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */



defined('_JEXEC') or die;

class SecretaryTableDocument extends \Joomla\CMS\Table\Table
{
	use \Secretary\TableAssets;

	/**
	 * Class constructor
	 *
	 * @param mixed $db
	 */
	public function __construct(&$db)
	{
		parent::__construct('#__secretary_documents', 'id', $db);
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\Table\Table::bind()
	 */
	public function bind($array, $ignore = '')
	{
		if (!\Secretary\Joomla::getUser()->authorise('core.admin', 'com_secretary.document.' . $array['id']))
		{
			$actions = \Joomla\CMS\Access\Access::getActionsFromFile(JPATH_ADMINISTRATOR . '/components/com_secretary/access.xml', "/access/section[@name='document']/");
			$default_actions = \Joomla\CMS\Access\Access::getAssetRules('com_secretary.document.' . $array['id'])->getData();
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
	 * Whether a document may name this contact: none, the one it names
	 * already, or one the user may see. A document copies the contact's
	 * address, and its pages and placeholders show the contact's record.
	 *
	 * @param   mixed  $id      The contact the request names
	 * @param   mixed  $stored  The one the stored document names
	 *
	 * @return  boolean
	 */
	private function allowedContact($id, $stored)
	{
		$id = (int) $id;

		if ($id < 1 || $id === (int) $stored)
		{
			return true;
		}

		$contact = Secretary\Database::getQuery('subjects', $id, 'id', 'id,business,created_by');

		return !empty($contact) && \Secretary\Helpers\Access::canSee('subject', $contact);
	}

	/**
	 * Prepare data before saving
	 * 
	 * @param array $data
	 */
	public function prepareStore(&$data)
	{

		// Before anything is changed: the contact and its connection come by
		// their numbers from the request.
		$stored = json_decode((string) $this->subject, true);
		$posted = (is_array($data['subject'] ?? null)) ? $data['subject'] : array();

		if (!$this->allowedContact($data['subjectid'] ?? 0, $this->subjectid)
			|| !$this->allowedContact($posted[7] ?? 0, $stored[7] ?? 0))
		{
			throw new \RuntimeException(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT')));
		}

		$business = Secretary\Application::company();
		$data['business'] = $business['id'];
		$data['created_by'] = (!empty($this->created_by)) ? $this->created_by : \Secretary\Joomla::getUser()->id;

		// The document's own createdEntry, before the product counting below uses
		// it. A stored document keeps its own, whatever the form posts, or gets
		// one now if it still shares it with another.
		if (empty($data['id']))
		{
			$data['createdEntry'] = \Secretary\Helpers\Documents::freeCreatedEntry($data['createdEntry'] ?? 0);
		}
		else
		{
			\Secretary\Helpers\Products::separateDocuments(array((int) $data['id']));
			$data['createdEntry'] = (int) Secretary\Database::getQuery('documents', (int) $data['id'], 'id', 'createdEntry', 'loadResult', true);
		}

		// The deadline field is optional; an empty string is not a valid date for MySQL.
		if (empty($data['deadline']))
		{
			$data['deadline'] = null;
		}

		// Override items in JSON
		$itemsRow = array();
		$subtotalRow = array(0 => 0);
		$totalRow = array(0 => 0);
		$position = 0;
		$leftOut = 0;

		// The product usage as the form posts it: a new document's form starts
		// with its category's, and "none" is a choice too.
		$data['fields']['pUsage'] = (int) ($data['fields']['pUsage'] ?? 0);

		// Bereinigen aller alten Produktinformationen anhand des Entry, also when
		// the document no longer counts
		\Secretary\Helpers\Products::deleteOldProducts($data['createdEntry'], $data['fields']['pUsage'] ?? 1);

		// The form posts no line items when it has none (all removed, or none
		// added): the stored ones go then too, and the totals are 0.
		if (empty($data['items']) || !is_array($data['items']))
		{
			$data['items'] = array();
		}

		// Regular line items go through Secretary\Helpers\TaxCalc (the same engine,
		// same rounding, as media/secretary/js/secretary.taxcalc.js) so the stored
		// subtotal/total/taxtotal can never drift from what the live client-side
		// preview showed. Linked sub-document rows (product['id'] > 0) are a separate,
		// older feature that embeds another document's own already-computed
		// subtotal/total directly - they keep their original handling below and are
		// added on top of the regular items' totals; a discount (rabatt) applies only
		// to the regular items, not to embedded sub-document totals.
		$calcItems = array();

		foreach ($data['items'] as $product)
		{
			if (isset($product))
			{
				if (isset($product['id']) && $product['id'] > 0)
				{
					// A line naming another document takes its number and amounts:
					// only of one the user may see, of the active business. The id
					// comes from the request, the form offers no others.
					$result = Secretary\Database::getQuery('documents', (int) $product['id']);

					if (empty($result) || !\Secretary\Helpers\Access::canSee('document', $result))
					{
						$leftOut++;

						continue;
					}

					$itemsRow[$position]['id'] = (int) $result->id;
					$itemsRow[$position]['subjectid'] = (int) $result->subjectid;
					$itemsRow[$position]['title'] = htmlentities(trim($product['title'] ?? ''));
					$itemsRow[$position]['created'] = htmlentities($product['created'] ?? '');
					$itemsRow[$position]['deadline'] = htmlentities($product['deadline'] ?? '');

					$document = array();
					\Secretary\Helpers\Documents::getDocumentsPrepareRow($document, $result);

					$itemsRow[$position]['nr'] = htmlentities($document['nr']);
					$itemsRow[$position]['subtotal'] = floatval($document['subtotal']);
					$itemsRow[$position]['total'] = floatval($document['total']);
					$itemsRow[$position]['tax'] = floatval($document['tax']);

					$subtotalRow[$position] = $itemsRow[$position]['subtotal'];
					$totalRow[$position] = $itemsRow[$position]['total'];
				}
                else
				{
					$itemsRow[$position]['title'] = htmlentities(trim($product['title']));
					$itemsRow[$position]['description'] = htmlentities($product['description']);
					$itemsRow[$position]['pno'] = htmlentities($product['pno']);
					$itemsRow[$position]['quantity'] = ($product['quantity'] > 0) ? floatval($product['quantity']) : 0;

					$itemsRow[$position]['entity'] = htmlentities($product['entity']);
					$itemsRow[$position]['price'] = ($product['price'] > 0) ? floatval($product['price']) : 0;
					$itemsRow[$position]['total'] = ($product['total'] != 0) ? floatval($product['total']) : 0;
					$itemsRow[$position]['taxRate'] = ($product['total'] != 0) ? floatval($product['taxRate']) : 0;

					if ($product['quantity'] > 0 && $product['total'] == 0)
					{
						$itemsRow[$position]['total'] = (floatval($itemsRow[$position]['quantity']) * floatval($itemsRow[$position]['price']));
                    }

					if (empty($itemsRow[$position]['taxRate']) || $itemsRow[$position]['taxRate'] < 0)
					{
						$itemsRow[$position]['taxRate'] = 0;
                    }

					$calcItems[] = array(
						'total' => $itemsRow[$position]['total'],
						'taxRate' => $itemsRow[$position]['taxRate'],
					);

					// Update product, with the line's net amount, which the form does not post
					if ((!empty($itemsRow[$position]['title'])) && (($data['fields']['pUsage'] == 1) || ($data['fields']['pUsage'] == 2)))
					{
						$product['subtotal'] = \Secretary\Helpers\Products::lineSubtotal($itemsRow[$position], $data['taxtype']);
						$ok = \Secretary\Helpers\Products::addNewProduct($data['createdEntry'], $position, $data['catid'], $product, $data['fields']['pUsage']);
                    }
				}
				$position++;
			}
		}

		if ($leftOut > 0)
		{
			\Secretary\Joomla::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::plural('COM_SECRETARY_DOCUMENT_LINES_LEFT_OUT', $leftOut), 'warning');
		}

		// Make sure no redudant data documents if($data['fields']['pUsage'] == 0) unset($data['fields']['pUsage']);

		// Combination der Produkte
		$data['items'] = json_encode($itemsRow);

		$totals = \Secretary\Helpers\TaxCalc::computeDocumentTotals(
			(int) $data['taxtype'],
			$calcItems,
			array('amount' => (float) ($data['rabatt'] ?? 0))
		);

		$data['taxtotal'] = !empty($totals['byRateRaw']) ? json_encode($totals['byRateRaw']) : FALSE;
		$data['subtotal'] = $totals['subtotal'] + array_sum($subtotalRow);
		$data['total'] = $totals['total'] + array_sum($totalRow);

		$data['rabatt'] = !empty($data['rabatt']) ? $data['rabatt'] : 0;

		// Zeilenumbrüche zuerst entfernen, dann als neue speichern
		$data['title'] = Secretary\Utilities\Text::ripTags($data['title']);
		$data['text'] = Secretary\Utilities\Text::ripTags($data['text']);

		// Verbinden für Druckausgaben etc.
		ksort($data['subject']);
		
        if (!empty($data['subject']) && is_array($data['subject']))
		{
			$data['subject'] = \Secretary\Helpers\Subjects::cleanSubject($data['subject']);
			
            if (empty($data['subjectid']) && !empty($data['subject'][1]))
			{
				$data['subjectid'] = \Secretary\Helpers\Subjects::addNewSubject($data['subject'], $data['created']);
            }
			$data['subject'] = json_encode($data['subject']);
		}

		// Fields
		if (is_array($data['fields']))
		{
			// Wiederkehrende Einträge
			if (isset($data['repetition']))
			{
				$data['repetition'] = \Secretary\Helpers\Times::repetitionSettings($data['repetition']);
				\Secretary\Helpers\Times::cleanRepetitions($data['id'], $data['created']);
				
                if ($data['repetition']['check'] == 1 && $data['repetition']['zyklus'] > 0)
				{
					\Secretary\Helpers\Times::saveRepetition("documents", $data['id'], $data['created'], $data['repetition']);
					$data['fields']['repetition'] = $data['repetition'];
				}
			}

			if (isset($data['fields']['message']['template']) && $data['fields']['message']['template'] > 0 && empty($data['fields']['message']['text']))
			{
				$templateInfoFields = \Secretary\Helpers\Templates::getTemplateInfoFields($data);
				$emailTemplate = \Secretary\Helpers\Templates::getTemplate($data['fields']['message']['template']);
				$data['fields']['message']['subject'] = \Secretary\Helpers\Templates::transformTitle($emailTemplate->title, array('subject' => $data['subjectid']), $templateInfoFields);
				$data['fields']['message']['text'] = \Secretary\Utilities\Text::plain(\Secretary\Helpers\Templates::transformText($emailTemplate->text, array('subject' => $data['subjectid']), $templateInfoFields));
			}

			// Data Fields
			if (empty($data['fields']['message']) && isset($this->fields))
			{
				if ($fields = json_decode($this->fields, true))
				{
					$data['fields']['message'] = $fields['message'];
				}
			}
			$data['fields'] = \Secretary\Helpers\Items::saveFields($data['fields']);
		}
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\Table\Table::check()
	 */
	public function check()
	{

		// No Contact
		$subject = (array) json_decode($this->subject);
		
        if (strlen($subject[1]) < 1)
		{
			$errTitle = \Joomla\CMS\Language\Text::_('COM_SECRETARY_SUBJECT');
			$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', $errTitle));
			
            return false;
		}

		// Test Double Documents
		if (property_exists($this, 'nr'))
		{
			$NrExists = \Secretary\Helpers\Documents::getDoubleCategoryNumber($this->nr, $this->catid, $this->id);
			
            if (!empty($NrExists))
			{
				$this->setError(\Joomla\CMS\Language\Text::_('COM_SECRETARY_ERROR_DOUBLE_NO'));
				
                return false;
			}
		}

		// Negative totals
		if ($this->rabatt < 0)
		{
			$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', \Joomla\CMS\Language\Text::_('COM_SECRETARY_RABATT')));
			
            return false;
		}

		// Paid is higher than total
		if (!empty($this->paid) && ($this->paid > $this->total))
		{
			$errTitle = \Joomla\CMS\Language\Text::_('COM_SECRETARY_PAIDAMOUNT');
			$this->setError(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_ERROR_CHECK_THIS', $errTitle));
			
            return false;
		}
        elseif ($this->paid < 0)
		{
			$this->paid = 0;
		}

		return true;
	}

	/**
	 * Delete and save activity
	 *
	 * {@inheritDoc}
	 * @see \Joomla\CMS\Table\Table::delete()
	 */
	public function delete($pk = null)
	{
		// Its products are taken out by its createdEntry: none other's with them
		\Secretary\Helpers\Products::separateDocuments(array((int) $pk));

		$datas = Secretary\Database::getQuery('documents', $pk, 'id', '*', 'loadObject', true);

		$this->load($pk);

		$result = parent::delete($pk);
		
        if ($result)
		{
			// Uploads are kept: say so only when the document had any
			if ($this->hasUploads($pk, $datas))
			{
				\Secretary\Joomla::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT_DELETED_STATUS_UPLOADS'), 'warning');
			}

			// Activity
			\Secretary\Helpers\Activity::set('documents', 'deleted', $datas->catid, $pk, \Secretary\Joomla::getUser()->id);

			// Delete Products
			$datas->fields = json_decode((string) $datas->fields, true);
			\Secretary\Helpers\Products::deleteOldProducts($datas->createdEntry, $datas->fields['pUsage'] ?? 1);

			$repetition = \Joomla\CMS\Table\Table::getInstance('Repetition', 'SecretaryTable');
			$repetition->deleteRepetition($pk);
		}
		
        return $result;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\Table\Table::store()
	 */
	public function store($updateNulls = false)
	{
		// Documents made without the form (repetitions) need their own too
		if (empty($this->id))
		{
			$this->createdEntry = \Secretary\Helpers\Documents::freeCreatedEntry($this->createdEntry);
		}

		return parent::store($updateNulls);
	}

	/**
	 * Whether a document has uploads linked to it
	 *
	 * @param int $pk document id
	 * @param object|null $datas the document row
	 * @return boolean
	 */
	private function hasUploads($pk, $datas)
	{
		if (!empty($datas->upload))
		{
			return true;
		}

		$db = $this->getDbo();
		$query = $db->getQuery(true)
			->select('COUNT(*)')
			->from($db->quoteName('#__secretary_uploads'))
			->where($db->quoteName('extension') . ' = ' . $db->quote('documents'))
			->where($db->quoteName('itemID') . ' = ' . (int) $pk);

		return (int) $db->setQuery($query)->loadResult() > 0;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\Table\Table::_getAssetName()
	 */
	protected function _getAssetName()
	{
		$k = $this->_tbl_key;
		
        return 'com_secretary.document.' . (int) $this->$k;
	}

	/**
	 * {@inheritDoc}
	 * @see \Joomla\CMS\Table\Table::_getAssetParentId()
	 */
	protected function _getAssetParentId(?\Joomla\CMS\Table\Table $table = null, $id = null)
	{
		// Created in its place if missing, never null: Joomla would file the
		// asset at the top of the tree.
		return \Secretary\Assets::sectionId('document');
	}
}