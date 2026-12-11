{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
<div class="inventoryItemSummaryItems">
    <table class="table table-borderless table-hover mb-0">
        {if count($SIMPLIFIED_ITEMS)}
            <thead>
            <tr class="border-bottom">
                <td class="font-bold">{vtranslate('Item name', 'InventoryItem')}</td>
                <td class="font-bold textAlignRight">{vtranslate('Quantity', 'InventoryItem')}</td>
                <td class="font-bold">{vtranslate('Unit', 'InventoryItem')}</td>
                <td class="font-bold textAlignRight">{vtranslate('Price', 'InventoryItem')}</td>
                {if $SIMPLIFIED_DISCOUNT_VIEWABLE}
                    <td class="font-bold textAlignRight">{vtranslate('Discount', 'InventoryItem')}</td>
                {/if}
                {if !empty($SIMPLIFIED_TAXES)}
                    <td class="font-bold textAlignRight">{vtranslate('Tax', 'InventoryItem')}</td>
                {/if}
                <td class="font-bold textAlignRight">{vtranslate('Total', 'InventoryItem')}</td>
            </tr>
            </thead>
        {/if}
        <tbody>
        {foreach from=$SIMPLIFIED_ITEMS item=ROW}
            {if $ROW['is_text']}
                <tr class="border-bottom">
                    <td class="font-bold" colspan="{$SIMPLIFIED_COLUMNS}">{$ROW['item_text']|escape}</td>
                </tr>
            {else}
                <tr{if empty($ROW['description'])} class="border-bottom"{/if}>
                    <td class="font-bold">{$ROW['item_text']|escape}</td>
                    <td class="textAlignRight">{$ROW['quantity_display']}</td>
                    <td>{$SIMPLIFIED_UNITS[$ROW['unit']]|default:$ROW['unit']|escape}</td>
                    <td class="textAlignRight">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$ROW['price_display']}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                    {if $SIMPLIFIED_DISCOUNT_VIEWABLE}
                        <td class="textAlignRight"><span class="badge rounded-pill fw-semibold {if $ROW['discount_state'] eq 'auto'}bg-primary-subtle text-primary-emphasis{elseif $ROW['discount_state'] eq 'manual'}bg-warning-subtle text-warning-emphasis{else}bg-secondary-subtle text-secondary-emphasis{/if}" title="{$ROW['discount_title']|escape}">{$ROW['discount_display']}</span></td>
                    {/if}
                    {if !empty($SIMPLIFIED_TAXES)}
                        <td class="textAlignRight">{$ROW['tax_display']}</td>
                    {/if}
                    <td class="textAlignRight">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$ROW['total_display']}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                </tr>
                {if !empty($ROW['description'])}
                    <tr class="border-bottom">
                        <td colspan="{$SIMPLIFIED_COLUMNS}" class="text-muted small pt-0">{$ROW['description']|escape|nl2br}</td>
                    </tr>
                {/if}
            {/if}
        {foreachelse}
            <tr>
                <td class="font-bold textAlignCenter" colspan="{$SIMPLIFIED_COLUMNS}">{vtranslate('NO_ITEMS_FOUND', 'InventoryItem')}</td>
            </tr>
        {/foreach}
        </tbody>
        {if count($SIMPLIFIED_ITEMS)}
            <tfoot>
            <tr>
                <td colspan="{$SIMPLIFIED_COLUMNS - 1}" class="font-bold textAlignRight">{if empty($SIMPLIFIED_TAXES)}{vtranslate('Total', 'InventoryItem')}{else}{vtranslate('Total without VAT', 'InventoryItem')}{/if}</td>
                <td class="font-bold textAlignRight">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$PRICE_WITHOUT_VAT_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
            </tr>
            {if !empty($SIMPLIFIED_TAXES)}
                <tr>
                    <td colspan="{$SIMPLIFIED_COLUMNS - 1}" class="font-bold textAlignRight">{vtranslate('VAT', 'InventoryItem')}</td>
                    <td class="font-bold textAlignRight">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$VAT_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                </tr>
                <tr>
                    <td colspan="{$SIMPLIFIED_COLUMNS - 1}" class="font-bold textAlignRight">{vtranslate('Total with VAT', 'InventoryItem')}</td>
                    <td class="font-bold textAlignRight">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$PRICE_TOTAL_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                </tr>
            {/if}
            <tr>
                <td colspan="{$SIMPLIFIED_COLUMNS - 1}" class="font-bold textAlignRight">{vtranslate('Adjustment', 'InventoryItem')}</td>
                <td class="font-bold textAlignRight">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$ADJUSTMENT_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
            </tr>
            <tr>
                <td colspan="{$SIMPLIFIED_COLUMNS - 1}" class="font-bold textAlignRight">{vtranslate('Grand Total', 'InventoryItem')}</td>
                <td class="font-bold textAlignRight">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$GRAND_TOTAL_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
            </tr>
            </tfoot>
        {/if}
    </table>
</div>
