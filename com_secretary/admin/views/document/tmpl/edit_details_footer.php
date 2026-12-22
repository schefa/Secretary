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

<div class="row-fluid">
    <div class="col-md-6">
        <div class="control-group">	
            <div class="control-label"><?php echo $this->form->getLabel('text');?></div>
            <?php echo $this->form->getInput('text');?>
        </div>
    </div>
    
    <div class="col-md-6 document-summary">
    	
        <table class="secretary-table">
        
            <?php $rabattCSS = ( $this->item->rabatt != 0) ? "table-row" : "none"; ?>
            
        	<tr class="table-rabatt-row" style="display:<?php echo $rabattCSS; ?>;">
            	<td><strong>-</strong></td>
            	<td>
                    <?php echo $this->form->getLabel('rabatt');?>
                </td>
            	<td>
                    <div class="secretary-input-group clearfix pull-left">
                        <div class="secretary-input-group-left"><input type="number" step="0.01" value="<?php echo round($rabattProz,3); ?>" class="table-rabatt-proz text-center" id="jform_rabatt_proz" min="0" /></div>
                        <div class="secretary-input-group-right">%</div>
                    </div>
                </td>
            	<td>
                    <div class="pull-right secretary-input-group clearfix">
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
                    <div class="pull-right secretary-input-group document-clean-input clearfix">
                        <div class="secretary-input-group-left"><input type="text" class="btn-no-bg document-subtotal" name="jform[subtotal]" value="<?php //echo $this->item->subtotal; ?>" readonly="readonly" /></div>
                        <div class="secretary-input-group-right currency-control"><?php echo $this->item->currencySymbol; ?></div>
                    </div>
                </td>
            
            </tr>
        	<tr valign="top">
            	<td><span class="btn-blank-text"><strong>+</strong></span></td>
            	<td>
                    <span class="label-blank-text"><?php echo $this->form->getLabel('taxtype');?></span>
                </td>
            	<td><div class="pull-left select-arrow">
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
                    <div class="secretary-input-group document-clean-input clearfix">
                        <div class="secretary-input-group-left"><input type="text" class="btn-no-bg document-total" name="jform[total]" value="" readonly="readonly" /></div>
                        <div class="secretary-input-group-right currency-control"><?php echo $this->item->currencySymbol; ?></div>
                    </div>
                </td>
            </tr>
        
        </table>
        
    </div>
    
    <div class="document-summary-options">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="item-toggle-tax" autocomplete="off"<?php echo $this->taxRateColumn ? ' checked' : ''; ?> />
            <label class="form-check-label" for="item-toggle-tax"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_TAXRATE_EDIT'); ?></label>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="item-toggle-pno" autocomplete="off" />
            <label class="form-check-label" for="item-toggle-pno"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_PRODUCT_NO_TOGGLE'); ?></label>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="document-toggle-rabatt" autocomplete="off"<?php echo ($rabattCSS != 'none') ? ' checked' : ''; ?> />
            <label class="form-check-label" for="document-toggle-rabatt"><?php echo \Joomla\CMS\Language\Text::_('COM_SECRETARY_DOCUMENT_RABATTDIALOG');?></label>
        </div>
    </div>
    
</div>
   