<?php
/**
 * @package     Secretary
 * @copyright   Copyright (C) 2014-2026 Fjodor Schaefer. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
 
if ($this->item->rabatt != 0)
{
	$rabattProz	= ($this->item->rabatt / $this->item->total) * 100;
}
else
{
	$rabattProz	= 0.0;	
}
?>

<div class="secretary-columns">
    <div class="secretary-col-6">
        <div class="secretary-field">	
            <div class="secretary-field-label"><?php echo $this->form->getLabel('text');?></div>
            <?php echo $this->form->getInput('text');?>
        </div>
    </div>
    
    <div class="secretary-col-6 document-summary">
    	
        <table class="document-summary-table">
        
            <?php $rabattCSS = ( $this->item->rabatt != 0) ? "table-row" : "none"; ?>
            
        	<tr class="table-rabatt-row" style="display:<?php echo $rabattCSS; ?>;">
            	<td><strong>-</strong></td>
            	<td>
                    <?php echo $this->form->getLabel('rabatt');?>
                </td>
            	<td>
                    <div class="secretary-input-group">
                        <div class="secretary-input-group-left"><input type="number" step="0.01" value="<?php echo round($rabattProz,3); ?>" class="table-rabatt-proz secretary-text-center" id="jform_rabatt_proz" min="0" /></div>
                        <div class="secretary-input-group-right">%</div>
                    </div>
                </td>
            	<td>
                    <div class="secretary-input-group secretary-justify-end">
                        <div class="secretary-input-group-left"><?php echo $this->form->getInput('rabatt');?></div>
                        <div class="secretary-input-group-right currency-control"><?php echo $this->item->currencySymbol; ?></div>
                    </div>
                </td>
            </tr>
        
        	<tr>
            	<td></td>
            	<td><?php echo $this->form->getLabel('subtotal');?>
                </td>
            	<td>
                </td>
            	<td>
                    <div class="secretary-input-group secretary-justify-end document-clean-input">
                        <div class="secretary-input-group-left"><input type="text" class="secretary-input-plain document-subtotal" name="jform[subtotal]" value="<?php //echo $this->item->subtotal; ?>" readonly="readonly" /></div>
                        <div class="secretary-input-group-right currency-control"><?php echo $this->item->currencySymbol; ?></div>
                    </div>
                </td>
            
            </tr>
        	<tr valign="top">
            	<td><span class="secretary-blank-text"><strong>+</strong></span></td>
            	<td>
                    <span class="secretary-blank-label"><?php echo $this->form->getLabel('taxtype');?></span>
                </td>
            	<td><div class="select-arrow">
                    <?php echo $this->form->getInput('taxtype');?>
                    </div> 
                </td>
            	<td><div class="document-taxrate"></div>
                </td>
            </tr>

        	<tr>
            	<td colspan="4"><hr class="document-endsumme-hr" />
                </td>
            </tr>
        
        	<tr class="secretary-document-total">
            	<td></td>
            	<td><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TOTAL');?>
                </td>
            	<td>
                </td>
            	<td>
                    <div class="secretary-input-group secretary-justify-end document-clean-input">
                        <div class="secretary-input-group-left"><input type="text" class="secretary-input-plain document-total" name="jform[total]" value="" readonly="readonly" /></div>
                        <div class="secretary-input-group-right currency-control"><?php echo $this->item->currencySymbol; ?></div>
                    </div>
                </td>
            </tr>
        
        </table>
        
    </div>
</div>

<div class="document-summary-options">
    <div class="secretary-switch">
        <input type="checkbox" role="switch" id="item-toggle-tax" autocomplete="off"<?php echo $this->taxRateColumn ? ' checked' : ''; ?> />
        <label for="item-toggle-tax"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TAXRATE_EDIT'); ?></label>
    </div>
    <div class="secretary-switch">
        <input type="checkbox" role="switch" id="item-toggle-pno" autocomplete="off" />
        <label for="item-toggle-pno"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_NO_TOGGLE'); ?></label>
    </div>
    <div class="secretary-switch">
        <input type="checkbox" role="switch" id="document-toggle-rabatt" autocomplete="off"<?php echo ($rabattCSS != 'none') ? ' checked' : ''; ?> />
        <label for="document-toggle-rabatt"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT_RABATTDIALOG');?></label>
    </div>
</div>   