{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

{* Simplified product block: read-only, the items are changed in the edit view *}
<div class="{$BLOCK_MARGIN_CLASS|default:'mt-3'} bg-body rounded block block_{$BLOCK_LABEL_KEY} simplifiedItemsDetail" data-block="{$BLOCK_LABEL_KEY}" data-blockid="{$BLOCK_LIST[$BLOCK_LABEL_KEY]->get('id')}">
    <div class="p-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span class="fs-4 fw-bold text-truncate">{vtranslate($BLOCK_LABEL_KEY, $MODULE_NAME)}</span>
        {if !empty($AUTO_DISCOUNTS_RECALCULABLE)}
            <button type="button" class="btn btn-outline-secondary recalculateAutoDiscounts" title="{vtranslate('LBL_RECALCULATE_AUTO_DISCOUNTS_DESCRIPTION', 'InventoryItem')}">
                <i class="fa fa-refresh me-2"></i>
                <span>{vtranslate('LBL_RECALCULATE_AUTO_DISCOUNTS', 'InventoryItem')}</span>
            </button>
        {/if}
    </div>
    <div class="px-3 pb-3">
        <div class="table-responsive">
            <table class="table table-borderless table-hover align-middle mb-0">
                <thead>
                <tr class="border-bottom">
                    <th class="fw-bold w-50">{vtranslate('Item name', 'InventoryItem')}</th>
                    <th class="fw-bold text-end">{vtranslate('Quantity', 'InventoryItem')}</th>
                    <th class="fw-bold">{vtranslate('Unit', 'InventoryItem')}</th>
                    <th class="fw-bold text-end">{vtranslate('Price', 'InventoryItem')}</th>
                    {if $SIMPLIFIED_DISCOUNT_VIEWABLE}
                        <th class="fw-bold text-end">{vtranslate('Discount', 'InventoryItem')}</th>
                    {/if}
                    {if !empty($SIMPLIFIED_TAXES)}
                        <th class="fw-bold text-end">{vtranslate('Tax', 'InventoryItem')}</th>
                    {/if}
                    <th class="fw-bold text-end">{vtranslate('Total', 'InventoryItem')}</th>
                </tr>
                </thead>
                <tbody>
                {foreach item=ROW from=$SIMPLIFIED_ITEMS}
                    {if $ROW['is_text']}
                        <tr class="border-bottom">
                            <td colspan="{$SIMPLIFIED_COLUMNS}" class="fw-bold">{$ROW['item_text']|escape}</td>
                        </tr>
                    {else}
                        <tr{if empty($ROW['description'])} class="border-bottom"{/if}>
                            <td>
                                {* The name in bold and an icon which opens the product or service in a new window, like in the standard block *}
                                <strong>{$ROW['item_text']|escape}</strong>
                                {if !empty($ROW['productid']) && !empty($ROW['module'])}
                                    <small><a class="text-primary ms-1" href="index.php?module={$ROW['module']}&view=Detail&record={$ROW['productid']}" target="_blank" title="{vtranslate($ROW['module'], $ROW['module'])|escape}"><i class="fa fa-external-link text-secondary"></i></a></small>
                                {/if}
                            </td>
                            <td class="text-end">{$ROW['quantity_display']}</td>
                            <td>{$SIMPLIFIED_UNITS[$ROW['unit']]|default:$ROW['unit']|escape}</td>
                            <td class="text-end">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$ROW['price_display']}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                            {if $SIMPLIFIED_DISCOUNT_VIEWABLE}
                                {* Blue: automatic discount, yellow: changed by hand, grey: no discount *}
                                <td class="text-end"><span class="badge rounded-pill fw-semibold {if $ROW['discount_state'] eq 'auto'}bg-primary-subtle text-primary-emphasis{elseif $ROW['discount_state'] eq 'manual'}bg-warning-subtle text-warning-emphasis{else}bg-secondary-subtle text-secondary-emphasis{/if}" title="{$ROW['discount_title']|escape}">{$ROW['discount_display']}</span></td>
                            {/if}
                            {if !empty($SIMPLIFIED_TAXES)}
                                <td class="text-end">{$ROW['tax_display']}</td>
                            {/if}
                            <td class="text-end">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$ROW['total_display']}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                        </tr>
                        {if !empty($ROW['description'])}
                            <tr class="border-bottom">
                                <td colspan="{$SIMPLIFIED_COLUMNS}" class="text-muted small pt-0">{$ROW['description']|escape|nl2br}</td>
                            </tr>
                        {/if}
                    {/if}
                {foreachelse}
                    <tr>
                        <td colspan="{$SIMPLIFIED_COLUMNS}" class="text-center">{vtranslate('NO_ITEMS_FOUND', 'InventoryItem')}</td>
                    </tr>
                {/foreach}
                </tbody>
            </table>
        </div>
        {if count($SIMPLIFIED_ITEMS)}
            {* Totals of the document below the table on the right, the same rows as in the standard block *}
            <div class="d-flex justify-content-end mt-3">
                <div class="flex-shrink-0 w-100" style="max-width: 390px;">
                    <table class="table table-borderless m-0 simplifiedItemsTotals">
                        <tbody>
                        <tr>
                            <td class="text-end fw-bold">{if empty($SIMPLIFIED_TAXES)}{vtranslate('Total', 'InventoryItem')}{else}{vtranslate('Total without VAT', 'InventoryItem')}{/if}</td>
                            <td class="text-end fw-bold">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$PRICE_WITHOUT_VAT_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                        </tr>
                        {if !empty($SIMPLIFIED_TAXES)}
                            <tr>
                                <td class="text-end fw-bold">{vtranslate('VAT', 'InventoryItem')}</td>
                                <td class="text-end fw-bold">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$VAT_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                            </tr>
                            <tr>
                                <td class="text-end fw-bold">{vtranslate('Total with VAT', 'InventoryItem')}</td>
                                <td class="text-end fw-bold">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$PRICE_TOTAL_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                            </tr>
                        {/if}
                        <tr>
                            <td class="text-end fw-bold">{vtranslate('Adjustment', 'InventoryItem')}</td>
                            <td class="text-end fw-bold">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$ADJUSTMENT_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                        </tr>
                        <tr>
                            <td class="text-end fw-bold">{vtranslate('Grand Total', 'InventoryItem')}</td>
                            <td class="text-end fw-bold">{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem') PLACE='before'}{$GRAND_TOTAL_DISPLAY}{include file=vtemplate_path('partials/SimplifiedCurrencySymbol.tpl', 'InventoryItem')}</td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        {/if}
    </div>
</div>
