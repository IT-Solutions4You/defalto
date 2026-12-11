{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

{* A text row is the full width of the table, it only has the text. The other rows are the product or service with quantity, unit, price, discount, tax and total
   and below them a row with the description. Every item is one tbody, so that both of its rows are added and removed together *}
{assign var=IS_TEXT_ROW value=empty($ROW['module'])}
{if !$IS_TEXT_ROW && !empty($SIMPLIFIED_UNITS_BY_MODULE[$ROW['module']])}
    {assign var=ROW_UNITS value=$SIMPLIFIED_UNITS_BY_MODULE[$ROW['module']]}
{else}
    {assign var=ROW_UNITS value=$SIMPLIFIED_UNITS}
{/if}
<tbody class="simplifiedItemRow{if $IS_TEXT_ROW} simplifiedTextRow{/if}" data-row-index="{$ROW_INDEX}" data-module="{$ROW['module']|default:''}" data-discount-type="{$ROW['discount_type']|default:''}" data-discount="{$ROW['discount']|default:0}" data-discount-amount="{$ROW['discount_amount']|default:0}" data-auto-discount="{$ROW['auto_discount']|default:''}" data-auto-discount-label="{$ROW['auto_discount_label']|default:''|escape}">
<tr class="simplifiedItemMainRow">
    <td{if $IS_TEXT_ROW} colspan="{$SIMPLIFIED_COLUMNS - 1}"{/if}>
        <input type="hidden" name="simplified_items[{$ROW_INDEX}][id]" value="{$ROW['id']}">
        <input type="hidden" class="simplifiedItemProductId" name="simplified_items[{$ROW_INDEX}][productid]" value="{$ROW['productid']|default:0}">
        <input type="hidden" class="simplifiedItemDeleted" name="simplified_items[{$ROW_INDEX}][deleted]" value="0">
        {if !$IS_TEXT_ROW}
            {* Not visible, but saved with the item: the purchase cost of the product (the margin is calculated from it) and the price book the price comes from *}
            <input type="hidden" class="simplifiedItemPurchaseCost" name="simplified_items[{$ROW_INDEX}][purchase_cost]" value="{$ROW['purchase_cost']|default:''}">
            <input type="hidden" class="simplifiedItemPriceBookId" name="simplified_items[{$ROW_INDEX}][pricebookid]" value="{$ROW['pricebookid']|default:0}">
        {/if}
        {* The row is moved by dragging the handle, the position is saved with the item *}
        <input type="hidden" class="simplifiedItemPosition" name="simplified_items[{$ROW_INDEX}][position]" value="{$ROW_INDEX}">
        <div class="d-flex align-items-center gap-2">
            <a class="simplifiedItemHandle text-secondary" style="cursor: move;" title="{vtranslate('LBL_DRAG', 'InventoryItem')}"><i class="fa fa-arrows-v fa-fw"></i></a>
            <input type="text" class="form-control fw-bold simplifiedItemText" placeholder="{if !$IS_TEXT_ROW}{vtranslate($ROW['module'], $ROW['module'])}{else}{vtranslate('TEXT', 'InventoryItem')}{/if}" name="simplified_items[{$ROW_INDEX}][item_text]" value="{$ROW['item_text']|escape}" data-rule-required="true" autocomplete="off">
        </div>
    </td>
    {if !$IS_TEXT_ROW}
        <td>
            <input type="text" inputmode="decimal" class="form-control text-end simplifiedItemQuantity" name="simplified_items[{$ROW_INDEX}][quantity]" value="{$ROW['quantity']}" autocomplete="off">
        </td>
        <td>
            {* A text input like in the standard block: the label of the unit of the product or service is filled in when it is selected, any text can be written. The server converts a label back to the stored value *}
            <input type="text" class="form-control simplifiedItemUnit" name="simplified_items[{$ROW_INDEX}][unit]" value="{if isset($ROW_UNITS[$ROW['unit']])}{$ROW_UNITS[$ROW['unit']]|escape}{else}{$ROW['unit']|escape}{/if}" autocomplete="off">
        </td>
        <td>
            {* The symbol of the currency of the document, it is changed together with the currency *}
            <div class="input-group">
                {if $SIMPLIFIED_SYMBOL_BEFORE}<span class="input-group-text simplifiedCurrencySymbol">{$SIMPLIFIED_CURRENCY_SYMBOL|escape}</span>{/if}
                <input type="text" inputmode="decimal" class="form-control text-end simplifiedItemPrice" name="simplified_items[{$ROW_INDEX}][price]" value="{$ROW['price']}" autocomplete="off">
                {if !$SIMPLIFIED_SYMBOL_BEFORE}<span class="input-group-text simplifiedCurrencySymbol">{$SIMPLIFIED_CURRENCY_SYMBOL|escape}</span>{/if}
            </div>
        </td>
        {if $SIMPLIFIED_DISCOUNT_VIEWABLE}
            <td class="text-end">
                {* Percentage discount of the item. Empty: the stored discount stays, a new or changed product gets the automatic discount.
                   The script colours the state (automatic, manual, none) and writes its tooltip *}
                {if $SIMPLIFIED_DISCOUNT_EDITABLE}
                    <div class="input-group">
                        <input type="text" inputmode="decimal" class="form-control text-end simplifiedItemDiscount" name="simplified_items[{$ROW_INDEX}][discount]" value="{$ROW['discount_input']|default:''}" placeholder="0" autocomplete="off">
                        <span class="input-group-text simplifiedItemDiscountState">%</span>
                    </div>
                {else}
                    <span class="badge rounded-pill fw-semibold bg-secondary-subtle text-secondary-emphasis simplifiedItemDiscountState"></span>
                {/if}
            </td>
        {/if}
        {if !empty($SIMPLIFIED_TAXES)}
            <td>
                {* The options are the taxes of the product, filled when it is selected. The value is the percentage, the same as in the standard block *}
                <input type="hidden" class="simplifiedItemTaxId" name="simplified_items[{$ROW_INDEX}][taxid]" value="{$ROW['taxid']|default:0}">
                <select class="form-select inputElement select2 text-end simplifiedItemTax" name="simplified_items[{$ROW_INDEX}][tax]">
                    <option value="0" data-taxid="0">{vtranslate('No Tax', 'InventoryItem')}</option>
                    {assign var=TAX_FOUND value=false}
                    {foreach item=TAX from=$SIMPLIFIED_TAXES}
                        {if $TAX['taxid'] eq $ROW['taxid'] && (float)$TAX['percentage'] eq (float)$ROW['tax']}{assign var=TAX_FOUND value=true}{/if}
                        <option value="{$TAX['percentage']}" data-taxid="{$TAX['taxid']}" {if $TAX['taxid'] eq $ROW['taxid'] && (float)$TAX['percentage'] eq (float)$ROW['tax']}selected{/if}>{$TAX['tax_label']|escape} ({$TAX['percentage']}%)</option>
                    {/foreach}
                    {if (float)$ROW['tax'] > 0 && !$TAX_FOUND}
                        {* Saved value of a tax which has changed since or which depends on the region *}
                        <option value="{$ROW['tax']}" data-taxid="{$ROW['taxid']|default:0}" selected>{$ROW['tax']}%</option>
                    {/if}
                </select>
            </td>
        {/if}
        <td class="text-end">
            {* Total of the row with the tax *}
            {include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}<span class="simplifiedItemTotal" data-total="{$ROW['total']|default:0}">{$ROW['total']}</span>{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}
        </td>
    {else}
        {* The text ends at the Tax column like the description, the Total column is empty *}
        <td></td>
    {/if}
    <td class="text-end">
        <button type="button" class="btn btn-sm btn-outline-secondary removeSimplifiedItem" title="{vtranslate('LBL_REMOVE', 'Vtiger')}"><i class="fa fa-trash"></i></button>
    </td>
</tr>
{if !$IS_TEXT_ROW}
    <tr class="simplifiedItemDescriptionRow">
        {* The description ends at the tax, the total and the remove button are not under it *}
        <td colspan="{$SIMPLIFIED_COLUMNS - 1}">
            {* One line, 4 lines while the user writes in it *}
            {* Starts under the item name: the invisible icon has the width of the drag handle in front of the name *}
            <div class="d-flex align-items-start gap-2">
                <i class="fa fa-arrows-v fa-fw invisible mt-2"></i>
                <textarea class="form-control flex-grow-1 simplifiedItemDescription" style="min-width: 0;" rows="1" placeholder="{vtranslate('Description', 'InventoryItem')}" name="simplified_items[{$ROW_INDEX}][description]">{$ROW['description']|default:''|escape}</textarea>
            </div>
        </td>
        <td colspan="2"></td>
    </tr>
{/if}
</tbody>
