{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="accountDiscountsWidget">
        {foreach from=$ACCOUNT_DISCOUNT_RECORDS item=ASSIGNED_RECORD}
            <div class="mb-2">
                <span class="text-secondary me-2">{$ASSIGNED_RECORD['field_label']|escape:'html'}:</span>
                {if $ASSIGNED_RECORD['url']}
                    <a href="{$ASSIGNED_RECORD['url']|escape:'html'}">{$ASSIGNED_RECORD['name']|escape:'html'}</a>
                {elseif $ASSIGNED_RECORD['name']}
                    {$ASSIGNED_RECORD['name']|escape:'html'}
                {else}
                    <span class="text-secondary">–</span>
                {/if}
            </div>
        {/foreach}
        {if empty($ACCOUNT_DISCOUNT_ROWS)}
            {include file='SummaryWidgetEmpty.tpl'|vtemplate_path:'Vtiger' EMPTY_STATE_LABEL='LBL_ACCOUNT_DISCOUNTS_EMPTY' EMPTY_STATE_MODULE=$MODULE}
        {else}
            <table class="table table-borderless table-hover mb-0 accountDiscountsTable">
                <thead>
                    <tr class="border-bottom">
                        <td class="fw-bold">{vtranslate('LBL_ACCOUNT_DISCOUNTS_TARGET', $MODULE)}</td>
                        <td class="fw-bold text-end">{vtranslate('LBL_ACCOUNT_DISCOUNTS_DISCOUNT', $MODULE)}</td>
                        <td class="fw-bold">{vtranslate('LBL_ACCOUNT_DISCOUNTS_SOURCE', $MODULE)}</td>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$ACCOUNT_DISCOUNT_ROWS item=DISCOUNT_ROW}
                        <tr class="border-bottom" data-scope="{$DISCOUNT_ROW['scope']|escape:'html'}">
                            <td class="text-break">{$DISCOUNT_ROW['target_label']|escape:'html'}</td>
                            <td class="text-end text-nowrap fw-semibold">{$DISCOUNT_ROW['discount']|escape:'html'}</td>
                            <td class="{if 'discount' eq $DISCOUNT_ROW['scope']}text-secondary{/if}">{$DISCOUNT_ROW['source_label']|escape:'html'}</td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        {/if}
    </div>
{/strip}
