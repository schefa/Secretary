<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */


defined( '_JEXEC' ) or die( 'Restricted access' );

$template = $this->defaultTemplate ?? null;

// The template's margins in millimetres, left, right, top and bottom, as its PDF takes them
$parts = isset($template->margins) ? explode(';', (string) $template->margins) : array();
$margins = array();

foreach (array(15, 15, 10, 10) as $i => $default)
{
	$margins[$i] = (isset($parts[$i]) && is_numeric(trim($parts[$i]))) ? (float) trim($parts[$i]) : $default;
}
?>

<?php if (isset($template))
{
    // The template's own styles, on the screen as on paper: the preview shows what a print gives
    ?>
    <style>
    <?php // A "<" in it, written as CSS writes one in a string, cannot end the element
    echo str_replace('<', '\\3c ', (string) $template->css); ?>
    </style>
<?php } ?>
<style media="print">
/* On paper the template's margins are the page's, and the preview has no heading,
   nor the border the colour scheme gives the page's right-hand edge */
@page {
	margin: <?php echo $margins[2]; ?>mm <?php echo $margins[1]; ?>mm <?php echo $margins[3]; ?>mm <?php echo $margins[0]; ?>mm;
}
.secretary-modal-top {
	display: none;
}
html body {
	border: 0;
}
.secretary-preview-page {
	padding-left: 0 !important;
	padding-right: 0 !important;
}
</style>

<div class="secretary-modal-top">
    <h3><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PREVIEW'); ?></h3>

    <?php if (isset($template))
    {
        // In a dialog this button moves into its header, left of the close button
        ?>
    <button type="button" class="secretary-btn secretary-btn-primary secretary-btn-small" data-secretary-print data-dialog-header-button><span class="fa fa-print" aria-hidden="true"></span> <?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRINT'); ?></button>
    <?php } ?>
</div>

<div id="section-to-print">

	<div class="secretary-preview-page" style="padding-left:<?php echo $margins[0]?>mm;padding-right:<?php echo $margins[1]?>mm;">

    <?php if (isset($template))
    {
        ?>
        <?php echo \Secretary\Helpers\Templates::transformText($template->header, array('subject'=>$this->item->subjectid), $this->item->templateInfoFields ); ?>

		<div style="padding-top:<?php echo $margins[2]?>mm;padding-bottom:<?php echo $margins[3]?>mm">
        <?php echo \Secretary\Helpers\Templates::transformText($template->text, array('subject'=>$this->item->subjectid), $this->item->templateInfoFields ); ?>
        </div>
        <?php echo \Secretary\Helpers\Templates::transformText($template->footer, array('subject'=>$this->item->subjectid), $this->item->templateInfoFields ); ?>
    <?php }
    else
    {
        echo '<div class="secretary-message secretary-message-warning">'. \Joomla\CMS\Language\Text::_('COM_SECRETARY_EMAIL_NOTEMPLATE'). '</div>'; } ?>

    </div>
</div>
