{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="discountDefinition bg-body rounded p-3" data-record="{$RECORD_ID}">
        <div class="text-secondary mb-3">{vtranslate('LBL_DEFINITION_HELP', $MODULE)}</div>
        <div class="table-responsive">
            <table class="table table-borderless align-middle mb-0">
                <thead>
                    <tr class="border-bottom">
                        <th>{vtranslate('LBL_CATEGORY', $MODULE)}</th>
                        <th class="text-end w-25">{vtranslate('LBL_AUTOMATIC_DISCOUNT', $MODULE)}</th>
                        <th class="text-end w-25">{vtranslate('LBL_MAXIMUM_DISCOUNT', $MODULE)}</th>
                    </tr>
                </thead>
                {foreach from=$DEFINITION_SECTIONS item=SECTION}
                    <tbody>
                        <tr class="border-bottom">
                            <td class="fw-bold bg-body-secondary" colspan="3">{$SECTION['label']|escape:'html'}</td>
                        </tr>
                        {foreach from=$SECTION['rows'] item=ROW}
                            <tr class="border-bottom discountDefinitionRow" data-item-module="{$ROW['item_module']}" data-category="{$ROW['category']|escape:'html'}">
                                <td class="text-break">{$ROW['label']|escape:'html'}</td>
                                {foreach from=['discount' => 'LBL_AUTOMATIC_DISCOUNT', 'max_discount' => 'LBL_MAXIMUM_DISCOUNT'] key=PERCENT_NAME item=PERCENT_LABEL}
                                    <td class="text-end">
                                        {if $IS_DEFINITION_EDITABLE}
                                            <div class="input-group">
                                                <input type="text" class="form-control text-end discountDefinitionPercent" data-name="{$PERCENT_NAME}" value="{$ROW[$PERCENT_NAME]|escape:'html'}" autocomplete="off" aria-label="{$ROW['label']|escape:'html'}: {vtranslate($PERCENT_LABEL, $MODULE)}">
                                                <span class="input-group-text">%</span>
                                            </div>
                                        {elseif '' neq $ROW[$PERCENT_NAME]}
                                            {$ROW[$PERCENT_NAME]|escape:'html'} %
                                        {else}
                                            <span class="text-secondary">–</span>
                                        {/if}
                                    </td>
                                {/foreach}
                            </tr>
                        {/foreach}
                    </tbody>
                {/foreach}
            </table>
        </div>
        {if $IS_DEFINITION_EDITABLE}
            <div class="text-end pt-3">
                <button type="button" class="btn btn-primary active discountDefinitionSave">{vtranslate('LBL_SAVE', $MODULE)}</button>
            </div>
        {/if}
    </div>
{/strip}
