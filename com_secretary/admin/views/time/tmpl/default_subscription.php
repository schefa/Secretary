<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

// The sign-up form, under the rule that time.subscription enforces.
$state = \Secretary\Helpers\Times::subscriptionState($this->item);

if ($state === 'open')
{
    ?>
        <div class="secretary-event-subscription-container">

        <h3><?php echo ucfirst( \Joomla\CMS\Language\Text::_('COM_SECRETARY_TIME_JOIN_EVENT') );?></h3>
        <form action="<?php echo \Joomla\CMS\Router\Route::_('index.php?option=com_secretary'); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="time-form">

            <?php // A user with a contact of their own signs up with it, anyone else with a name and e-mail address.
            if (\Secretary\Helpers\Access::userContactId() < 1)
            {
                ?>
			<input type="text" name="cname" placeholder="Name" />
			<input type="text" name="cemail" placeholder="Email" />
		<?php } ?>

			<button type="submit" class="secretary-btn secretary-btn-primary"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TIME_JOIN_EVENT');?></button>
            <input type="hidden" name="id" value="<?php echo Secretary\Security::encryptor('close',$this->item->id); ?>" />
            <input type="hidden" name="task" value="time.subscription" />
            <input type="hidden" name="extension" value="<?php echo $this->item->extension; ?>" />
            <?php echo \Joomla\CMS\HTML\HTMLHelper::_('form.token'); ?>
        </form>
        </div>

    <?php
}
elseif ($state === 'full' || $state === 'denied')
{
	$reason = \Joomla\CMS\Language\Text::_(($state === 'full') ? 'COM_SECRETARY_TIME_ENOUGH_ATTENDEES' : 'COM_SECRETARY_TIME_JOIN_BUT_NO_PERMISSION');
	echo '<div class="secretary-message secretary-message-warning">' . \Joomla\CMS\Language\Text::sprintf('COM_SECRETARY_TIME_JOIN_EVENT_NOT_POSSIBLE_BECAUSE', $reason) . '</div>';
}
?>
<br>