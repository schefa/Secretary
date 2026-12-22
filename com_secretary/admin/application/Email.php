<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

namespace Secretary;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;

defined('_JEXEC') or die;

class Email
{

	/**
	 * Sends a document by e-mail with its PDF attached: to its contact, or
	 * for a test to the current user. The PDF is rendered now, from the
	 * document as it is, in whatever language the sender uses.
	 *
	 * @param   object|false  $item  Document as SecretaryModelDocument::getItem() gives it
	 * @param   boolean       $test  Send to the current user; the document is not marked e-mailed
	 *
	 * @return  array  What the e-mail buttons show: msg, msgClass, result
	 */
	public static function emailDocument($item, $test = false)
	{
		$result = array(
			'msg' => Text::_('COM_SECRETARY_EMAIL_SENT_FAILED'),
			'msgClass' => 'warning',
			'result' => false
		);

		if (empty($item) || empty($item->id))
		{
			$result['msg'] .= ': ' . Text::_('JGLOBAL_RESOURCE_NOT_FOUND');

			return $result;
		}

		// Super Users only, and only documents of the active business, as in
		// the PDF view.
		if (!\Secretary\Helpers\Access::checkAdmin() || !\Secretary\Helpers\Access::canSee('document', $item))
		{
			$result['msg'] = Text::_('COM_SECRETARY_PERMISSION_FAILED');

			return $result;
		}

		// The message as saved in the e-mail dialog (getItem() fills an unsaved
		// one from the category's template, without its text).
		$fields = json_decode((string) \Secretary\Database::getQuery('documents', (int) $item->id, 'id', 'fields', 'loadResult'), true);
		$fields = is_array($fields) ? $fields : array();
		$message = (isset($fields['message']) && is_array($fields['message'])) ? $fields['message'] : array();

		if (empty($message['subject']))
		{
			$result['msg'] = Text::_('COM_SECRETARY_EMAIL_SENT_FAILED_NO_SUBJECT');

			return $result;
		}

		if ($test)
		{
			$user = \Secretary\Joomla::getUser();
			$name = $user->name;
			$email = $user->email;
		}
		else
		{
			$name = $item->subject[1] ?? '';
			$email = $item->subject[6] ?? '';
		}

		if (empty($name) || empty($email))
		{
			$result['msg'] .= ': ' . Text::_('COM_SECRETARY_EMAIL_SENT_FAILED_NO_RECIPIENT');

			return $result;
		}

		if (empty(\Secretary\Helpers\Templates::getTemplate((int) $item->template)))
		{
			$result['msg'] .= ': ' . Text::_('COM_SECRETARY_EMAIL_SENT_FAILED_NO_ATTACHMENT');
			$result['msgClass'] = 'error';

			return $result;
		}

		try
		{
			$attachment = array(\Secretary\Helpers\Documents::pdfFileName($item) => \Secretary\Helpers\Documents::pdf($item, true));

			// The text as the dialog shows it, its line breaks kept in the HTML
			$body = nl2br(htmlspecialchars(\Secretary\Helpers\Documents::emailText($item), ENT_QUOTES, 'UTF-8'), false);
			$sent = self::email($name, $email, $message['subject'], $body, $attachment);
		}
		catch (\Throwable $e)
		{
			$result['msg'] .= ': ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
			$result['msgClass'] = 'error';

			return $result;
		}

		if ($sent !== true)
		{
			$result['msgClass'] = 'error';

			return $result;
		}

		if (!$test)
		{
			$fields['message']['emailed'] = time();

			$db = \Secretary\Database::getDBO();
			$query = $db->getQuery(true)
				->update($db->quoteName('#__secretary_documents'))
				->set($db->quoteName('fields') . ' = ' . $db->quote(json_encode($fields)))
				->where($db->quoteName('id') . ' = ' . (int) $item->id);
			$db->setQuery($query)->execute();
		}

		$result['msg'] = Text::sprintf('COM_SECRETARY_EMAIL_SENT_TO', htmlspecialchars($email, ENT_QUOTES, 'UTF-8'));
		$result['msgClass'] = 'success';
		$result['result'] = true;

		return $result;
	}

	/**
	 * Sends an e-mail through Joomla's mailer.
	 *
	 * @param   string  $contact_to        Recipient's name
	 * @param   string  $contact_to_email  Recipient's address
	 * @param   string  $headline          Subject
	 * @param   string  $emailText         HTML body
	 * @param   array   $attachments       File name => content
	 *
	 * @return  boolean  Whether the mailer sent it
	 *
	 * @throws  \Exception  From the mailer
	 */
	public static function email($contact_to, $contact_to_email, $headline, $emailText, array $attachments = array())
	{
		$app = \Secretary\Joomla::getApplication();
		$user = \Secretary\Joomla::getUser();

		if (!isset($contact_to) || !isset($contact_to_email) || !isset($headline) || !isset($emailText))
		{
			return false;
		}

		$mailfrom = $app->getCfg('mailfrom');
		$fromname = $app->getCfg('fromname');
		$sitename = $app->getCfg('sitename');
		$body = "\r\n" . stripslashes($emailText);

		$mail = Factory::getMailer();
		$mail->isHTML(true);
		$mail->Encoding = 'base64';
		
		foreach ($attachments as $fileName => $content)
		{
			$type = (strtolower(substr($fileName, -4)) === '.pdf') ? 'application/pdf' : 'application/octet-stream';
			$mail->addStringAttachment($content, $fileName, 'base64', $type);
		}
		$mail->addRecipient($contact_to_email, $contact_to);
		$mail->setSender(array($mailfrom, $fromname));
		$mail->setSubject($headline);
		$mail->setBody($body);

		return $mail->Send() === true;
	}
}
