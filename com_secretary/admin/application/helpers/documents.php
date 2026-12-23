<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary\Helpers;

use stdClass;

defined('_JEXEC') or die;

class Documents
{

	/**
	 * A document's PDF, from its template, as the PDF view shows it and as
	 * the e-mail attaches it. Rendered on demand: a stored copy would miss
	 * every later change and every document not saved through the form.
	 *
	 * @param   object   $item    Document as SecretaryModelDocument::getItem() gives it
	 * @param   boolean  $return  Return the PDF instead of sending it to the browser
	 *
	 * @return  string|null  The PDF with $return
	 *
	 * @throws  \RuntimeException  404 when the document has no template
	 */
	public static function pdf($item, $return = false)
	{
		$template = Templates::getTemplate((int) $item->template);

		if (empty($template))
		{
			throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL_NOTEMPLATE'), 404);
		}

		$contact = array('subject' => $item->subjectid);
		$html    = Templates::transformText($template->text, $contact, $item->templateInfoFields);
		$header  = Templates::transformText($template->header, $contact, $item->templateInfoFields);
		$footer  = Templates::transformText($template->footer, $contact, $item->templateInfoFields);

		$config = array(
			'title'   => $item->document_title . '_' . $item->createdEntry,
			'dpi'     => $template->dpi,
			'format'  => $template->format,
			'header'  => $header,
			'footer'  => $footer,
			'margins' => $template->margins,
			'return'  => $return,
		);

		return \Secretary\PDF::getInstance()->execute($html, $template->css, $config);
	}

	/**
	 * File name of a document's PDF as an e-mail attachment: its title and
	 * number ("invoice-2026-17.pdf"), the title alone without a number.
	 *
	 * @param   object  $item  Document as SecretaryModelDocument::getItem() gives it
	 *
	 * @return  string
	 */
	public static function pdfFileName($item)
	{
		$nr = trim((string) $item->nr);
		$nr = ($nr === '0') ? '' : $nr;
		$name = \Joomla\CMS\Filter\OutputFilter::stringURLSafe(trim($item->document_title . ' ' . $nr));

		return ($name !== '' ? $name : 'document') . '.pdf';
	}

	/**
	 * The text of a document's e-mail, as the e-mail dialog shows it and as
	 * it is sent: the one saved for the document, else the one of its e-mail
	 * template. Plain text (see Text::plain()): the templates are HTML, and
	 * messages saved by earlier releases may be too.
	 *
	 * @param   object  $item  Document as SecretaryModelDocument::getItem() gives it
	 *
	 * @return  string
	 */
	public static function emailText($item)
	{
		$message = (isset($item->message) && is_array($item->message)) ? $item->message : array();
		$text = (string) ($message['text'] ?? '');

		if (trim($text) === '' && !empty($message['template']))
		{
			$template = Templates::getTemplate((int) $message['template']);

			if (!empty($template->text))
			{
				$text = Templates::transformText($template->text, array('subject' => $item->subjectid), $item->templateInfoFields ?? array());
			}
		}

		return \Secretary\Utilities\Text::plain($text);
	}

	/**
	 * Method to acquit an invoice after due date
	 * 
	 * @param int $pk document id 
	 * @return boolean
	 */
	public static function acquit($pk)
	{
		if (!empty($pk))
		{
			$db = \Secretary\Database::getDBO();
			$user = \Secretary\Joomla::getUser();

			// Item
			$item = \Secretary\Database::getQuery('documents', $pk, 'id', 'id,business,created_by,total,created');

			if (empty($item) || !Access::inActiveBusiness('document', $item))
			{
				return false;
			}

			// ACL
			$canChange = false;
			
            if (($user->id == $item->created_by && $user->authorise('core.edit.own', 'com_secretary.document')) || $user->authorise('core.edit', 'com_secretary.document'))
			{
				$canChange = true;
			}
            else
			{
				$canChange = $user->authorise('core.edit.state', 'com_secretary.document');
			}

			if ($canChange)
			{
				$sql = $db->getQuery(true);

				$sql->update($db->qn('#__secretary_documents'))
					->set('paid="' . $db->escape($item->total) . '"')
					->where('id="' . $db->escape($pk) . '"');

				try
				{
					$db->setQuery($sql);
					$db->execute();
				}
                catch (\Exception $exception)
				{
					throw new \Exception($exception->getMessage());
				}

				$title = $item->created;
				\Secretary\Joomla::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_PAIDUP_THAT_DOCUMENT', $title));
			}
            else
			{
				throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_SECRETARY_PERMISSION_FAILED'), 403);
			}
		}
		
        return true;
	}

	/**
	 * Method to check if the document nr is already taken
	 *
	 * @return array|string|false empty when the number is free; when taken, the
	 *                            taken numbers within 5 of a plain number, or
	 *                            just the number when it has text (RE-12)
	 */
	public static function getDoubleCategoryNumber($nr_to_check, $catid, $id = false)
	{
		if (!empty($nr_to_check) && !empty($catid))
		{
			$return = '';
			$db = \Secretary\Database::getDBO();
			$sql = $db->getQuery(true);

			$sql->select("COUNT(*)")
				->from($db->qn('#__secretary_documents'))
				->where($db->qn('nr') . '=' . $db->quote($nr_to_check))
				->where($db->qn('catid') . '=' . (int) $catid);

			if (isset($id))
			{
				$sql->where($db->qn('id') . ' != ' . (int) $id);
			}

			$db->setQuery($sql);
			$NrExists = $db->loadResult();

			if (!empty($NrExists))
			{
				// Neighbours exist only for plain numbers; "RE-12" + 5 is a TypeError
				if (!is_numeric($nr_to_check))
				{
					return array($nr_to_check);
				}

				$up = $nr_to_check + 5;
				$down = $nr_to_check - 5;

				$sql = $db->getQuery(true);
				$sql->select('nr');
				$sql->from($db->qn('#__secretary_documents'));
				$sql->where($db->qn('catid') . '=' . (int) $catid);
				$sql->where($db->qn('nr') . ' BETWEEN ' . $down . ' AND ' . $up);
				
                if (!empty($id))
				{
					$sql->where($db->qn('id') . ' != ' . (int) $id);
				}

				$db->setQuery($sql);
				$return = $db->loadColumn();
			}

			return $return;
		}

		return false;
	}

	/**
	 * Prepares a Document  
	 */
	public static function getDocumentsPrepareRow(&$row, &$result)
	{

		if (!empty($result->id))
		{
			$row["id"] = $result->id;
			$row["category"] = isset($result->category) ? \Joomla\CMS\Language\Text::_($result->category) : '';
			$row["subjectid"] = $result->subjectid;
			$row["created"] = $result->created;

			if (!empty($result->title))
			{
				$row["title"] = \Secretary\Utilities::cleaner($result->title, true);
			}
            elseif (!empty($row["category"]))
			{
				$row["title"] = $row["category"];
			}
            else
			{
				$row["title"] = \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT');
			}

			$row["value"] = '# ' . \Secretary\Utilities::cleaner($result->nr, true) . ' | ' . $row["title"] . ' | ' . $result->created;
			
			// The contact's record, for the user who may see the contact: one
			// who may see the document may not see its contact.
			$contact = ($result->subjectid > 0) ? \Secretary\Database::getQuery('subjects', (int) $result->subjectid, 'id', 'id,business,created_by') : null;

            if (!empty($contact) && \Secretary\Helpers\Access::canSee('subject', $contact))
			{
				$model = \Joomla\CMS\MVC\Model\BaseDatabaseModel::getInstance('Subject', 'SecretaryModel');
				$subject = $model->getItem($result->subjectid);

				$row["subject"] = $subject;
			}
            else
			{
				$row["subject"] = new stdClass;
			}

			$row["total"] = round($result->total, 2);
			$row["subtotal"] = $result->subtotal;
			$row["taxtotal"] = $result->taxtotal;

			if ($tax = json_decode($result->taxtotal, true))
			{
				$row["tax"] = array_sum($tax);
			}
            else
			{
				$row["tax"] = (!empty($result->taxtotal)) ? $result->taxtotal : 0;
			}
			$row["taxtotal"] = $result->taxtotal;

			$row["taxtype"] = $result->taxtype;
			$row["deadline"] = $result->deadline;
			$row["currency"] = $result->currency;
			$row["rabatt"] = $result->rabatt;
			$row["created"] = $result->created;
			$row["nr"] = $result->nr;
		}
        else
		{
			$row["value"] = "";
		}
		unset($result);
	}

	/**
	 * The first second from $wanted on that no document has as its
	 * createdEntry; now if $wanted is empty. The product counting keys a
	 * document's lines by it and the products link back to the document by
	 * it: a copy (save as copy) or another document made in the same second
	 * that shared it undid each other's counting when saved or deleted.
	 *
	 * @param   integer  $wanted  Unix time the document was made at
	 *
	 * @return  integer
	 */
	public static function freeCreatedEntry($wanted)
	{
		$entry = ((int) $wanted > 0) ? (int) $wanted : time();
		$db    = \Secretary\Database::getDBO();

		while (true)
		{
			$query = $db->getQuery(true)
				->select('COUNT(*)')
				->from($db->qn('#__secretary_documents'))
				->where($db->qn('createdEntry') . ' = ' . $entry);

			if ((int) $db->setQuery($query)->loadResult() === 0)
			{
				return $entry;
			}

			$entry++;
		}
	}

	/**
	 * Search documents for a term
	 * 
	 * @param string $search term
	 * @return string JSON result
	 */
	public static function search($search)
	{
		$json = array();

		if (!isset($search) || strlen($search) <= 2)
		{
			exit;
		}

		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();

		$query = $db->getQuery(true);
		$query->select($db->qn(array('d.id', 'd.nr', 'd.title', 'd.total', 'd.subtotal', 'd.taxtotal', 'd.taxtype', 'd.deadline', 'd.currency', 'd.rabatt', 'd.subjectid', 'd.created', 'd.created_by')))
			->from($db->quoteName('#__secretary_documents', 'd'));

		$query->select('c.title as category,alias')
			->leftJoin($db->quoteName('#__secretary_folders', 'c') . ' ON c.id = d.catid');

		// The OR group needs its own parentheses: without them the business
		// condition bound only to the title match.
		$query->where('d.business = ' . (int) $business['id'])
			->where(\Secretary\Database::contains(array('d.title', 'd.nr', 'd.id'), $search))
			->order('d.created DESC');

		// Filtered per item like the documents list.
		foreach (\Secretary\Helpers\Access::loadVisible($query, 'document') as $result)
		{
			$row = array();
			\Secretary\Helpers\Documents::getDocumentsPrepareRow($row, $result);
			$json[] = $row;
		}

		flush();

		return json_encode($json);
	}

	/**
	 * Search document titles
	 */
	public static function searchTitle($search)
	{
		$json = array();

		if (!isset($search) || strlen($search) <= 2)
		{
			exit;
		}

		$business = \Secretary\Application::company();
		$db = \Secretary\Database::getDBO();

		$query = $db->getQuery(true);
		$query->select($db->qn(array('id', 'title', 'created_by', 'subjectid')));
		$query->from($db->qn("#__secretary_documents"));
		$query->where($db->qn('business') . ' = ' . (int) $business['id']);
		$query->where(\Secretary\Database::contains(array($db->qn('title')), $search));
		$query->order('title ASC');

		// Only titles of documents the user may see, as in the documents list.
		foreach (\Secretary\Helpers\Access::loadVisible($query, 'document', 10, 'title') as $result)
		{
			$json[] = array('value' => \Secretary\Utilities::cleaner($result->title, true));
		}

		return json_encode($json);
	}
}