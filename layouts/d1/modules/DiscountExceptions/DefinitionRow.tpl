{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{* Editable row of the definition tab: ROW (DiscountExceptions_Item_Model::getDisplayRows()) *}
{strip}
    <tr class="border-bottom discountExceptionRow" data-id="{$ROW['id']}">
        <td>
            <select class="form-select discountExceptionModule" aria-label="{vtranslate('LBL_ITEM_TYPE', $MODULE)}">
                {foreach from=$ITEM_MODULES item=ITEM_MODULE}
                    <option value="{$ITEM_MODULE}" {if $ITEM_MODULE eq $ROW['item_module']}selected="selected"{/if}>{vtranslate("SINGLE_{$ITEM_MODULE}", $ITEM_MODULE)}</option>
                {/foreach}
            </select>
        </td>
        <td>
            <div class="referencefield-wrapper {if $ROW['productid']}selected{/if}">
                <input name="popupReferenceModule" type="hidden" value="{$ROW['item_module']}">
                <div class="input-group flex-nowrap">
                    <input name="productid_display" type="text" class="autoComplete inputElement form-control rounded-start" value="{$ROW['label']|escape:'html'}" placeholder="{vtranslate('LBL_TYPE_SEARCH', 'Vtiger')}" aria-label="{vtranslate('LBL_ITEM', $MODULE)}" {if $ROW['productid']}readonly="readonly" disabled="disabled"{/if}>
                    <input name="productid" type="hidden" value="{$ROW['productid']}" class="sourceField">
                    <a href="#" class="clearReferenceSelection input-group-text {if !$ROW['productid']}hide{/if}"><i class="fa fa-xmark"></i></a>
                    <span class="input-group-addon relatedPopup cursorPointer input-group-text" title="{vtranslate('LBL_SELECT', 'Vtiger')}"><i class="fa fa-search"></i></span>
                </div>
            </div>
        </td>
        <td>
            <div class="input-group flex-nowrap">
                <input type="text" class="form-control text-end" data-name="discount" value="{$ROW['discount']|escape:'html'}" autocomplete="off" aria-label="{vtranslate('LBL_DISCOUNT', $MODULE)}">
                <span class="input-group-text">%</span>
            </div>
        </td>
        {foreach from=['valid_from' => 'LBL_VALID_FROM', 'valid_to' => 'LBL_VALID_TO'] key=DATE_NAME item=DATE_LABEL}
            <td>
                <div class="input-group flex-nowrap inputElement">
                    <input type="text" class="dateField form-control" data-name="{$DATE_NAME}" data-date-format="{$USER_DATE_FORMAT}" value="{$ROW[$DATE_NAME]|escape:'html'}" autocomplete="off" aria-label="{vtranslate($DATE_LABEL, $MODULE)}">
                    <div class="input-group-addon input-group-text"><i class="fa fa-calendar"></i></div>
                </div>
            </td>
        {/foreach}
        <td>
            <input type="text" class="form-control text-end" data-name="min_quantity" value="{$ROW['min_quantity']|escape:'html'}" autocomplete="off" aria-label="{vtranslate('LBL_MIN_QUANTITY', $MODULE)}">
        </td>
        <td class="text-end">
            <button type="button" class="btn text-secondary discountExceptionRemove" title="{vtranslate('LBL_DELETE', $MODULE)}"><i class="fa fa-trash"></i></button>
        </td>
    </tr>
{/strip}
