<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */


defined('_JEXEC') or die;


\Joomla\CMS\Form\FormHelper::loadFieldClass('list');

class JFormFieldSecretarySearch extends \Joomla\CMS\Form\Field\ListField
{

	protected $type = 'secretarysearch';

	public function getInput()
	{
		$jinput		= \Secretary\Joomla::getApplication()->input;
		$html		= array();
		$extension	= "";
		$module		= "";
		$value		= "";

		if (!empty($this->element['extension']))
		{
			$extension = (string) $this->element['extension'];
		}

		// Placeholder value instead of id
		if ($this->value > 0)
		{
			$value = $this->getValue($extension, $this->value);
			\Joomla\CMS\Factory::getDocument()->addScriptDeclaration('
				jQuery(document).ready(function(){
					Secretary.Search.drawBlockInput("input.search-' . $extension . '", ' . json_encode($value, JSON_HEX_TAG) . ');
				});
			');
		}

		// Extension (important for search in specific databases where needed)
		if (!empty($this->element['module']))
		{
			$module = (string) $this->element['module'];
		}
        elseif ($mod	= $jinput->getCmd('module'))
		{
			$module =  $mod;
		}
		
        if (!empty($module))
		{
			$module = 'data-extension="' . $module . '"';
		}

		// If value is set, then make a blocked input
		$html[] = '<input type="text" class="search-' . $extension . ' search-block-input" value="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '" ' . $module . ' />';
		$html[] = '<input id="' . $this->id . '" type="hidden" value="' . $this->value . '" name="' . $this->name . '">';

		// Budget for documents connection
		if ($extension == 'documents')
		{
			$html[] = '<div class="secretary-budget"><div class="budget"></div></div>';
		}

		return implode('', $html);
	}

	/**
	 * The chosen record as plain text
	 */
	private function getValue($extension, $value)
	{
		switch ($extension)
		{
			case 'documents':
				$db = \Secretary\Database::getDBO();
				$query = $db->getQuery(true);
				$query->select(" d.id, d.business, d.nr, d.title, d.total, d.subtotal, d.taxtotal, d.taxtype, d.currency, d.rabatt, d.subjectid, d.created, d.deadline, d.created_by")
					->from($db->quoteName('#__secretary_documents', 'd'))
					->select('c.title as category')
					->leftJoin($db->qn('#__secretary_folders', 'c') . ' ON c.id = d.catid')
					->where('d.id = ' . intval($value));
				$db->setQuery($query);
				$object = $db->loadObject();

				// The number is stored with the record: someone else may have
				// named a document this user may not see.
				if (empty($object) || !\Secretary\Helpers\Access::canSee('document', $object))
				{
					return '';
				}

				$row	= array();
				\Secretary\Helpers\Documents::getDocumentsPrepareRow($row, $object);
				$result	= $row['value'];

				echo '<script>var budget = ' . json_encode($row, JSON_HEX_TAG) . ';</script>';

				break;

			case 'locations':
				$result = Secretary\Utilities::cleaner(Secretary\Database::getQuery($extension, $value, 'id', 'title', 'loadResult'), true);
				break;
			default:
				$result = "";
				break;
		}

		return $result;
	}
}
