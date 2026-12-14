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
        {if $ACCOUNT_DISCOUNT_GROUP_LABEL || $ACCOUNT_DISCOUNT_EXCEPTION_URL}
            <div class="d-flex align-items-center mb-2">
                {if $ACCOUNT_DISCOUNT_GROUP_LABEL}
                    <div class="me-auto accountDiscountGroup">
                        <span class="text-secondary">{$ACCOUNT_DISCOUNT_GROUP_LABEL|escape:'html'}:</span>
                        {if $ACCOUNT_DISCOUNT_GROUP}
                            <span class="badge text-bg-primary ms-2">{$ACCOUNT_DISCOUNT_GROUP|escape:'html'}</span>
                        {else}
                            <span class="text-secondary ms-2">–</span>
                        {/if}
                    </div>
                {/if}
                {if $ACCOUNT_DISCOUNT_EXCEPTION_URL}
                    <a class="btn btn-sm text-secondary fw-bold ms-auto accountDiscountAddException" href="{$ACCOUNT_DISCOUNT_EXCEPTION_URL|escape:'html'}">
                        <i class="fa fa-plus"></i>
                        <span class="ms-2">{vtranslate('LBL_ACCOUNT_DISCOUNTS_ADD_EXCEPTION', $MODULE)}</span>
                    </a>
                {/if}
            </div>
        {/if}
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
                            <td class="{if 'matrix' eq $DISCOUNT_ROW['scope']}text-secondary{/if}"{if $DISCOUNT_ROW['note']} title="{$DISCOUNT_ROW['note']|escape:'html'}"{/if}>{$DISCOUNT_ROW['source_label']|escape:'html'}</td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        {/if}
    </div>
{/strip}
