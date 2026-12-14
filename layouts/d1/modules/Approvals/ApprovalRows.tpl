{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <table class="table table-sm mb-2">
        <thead>
            <tr>
                <th>{vtranslate('LBL_ROW_PRODUCT', 'Approvals')}</th>
                <th>{vtranslate('LBL_ROW_CATEGORY', 'Approvals')}</th>
                <th class="text-end">{vtranslate('LBL_ROW_DISCOUNT', 'Approvals')}</th>
                <th class="text-end">{vtranslate('LBL_ROW_LIMIT', 'Approvals')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$APPROVAL_ROWS item=APPROVAL_ROW}
                <tr>
                    <td>{$APPROVAL_ROW['product']|escape}</td>
                    <td>{$APPROVAL_ROW['row']|escape}{if $APPROVAL_ROW['column']} / {$APPROVAL_ROW['column']|escape}{/if}</td>
                    <td class="text-end text-nowrap fw-semibold">{Approvals_ItemDiscountCheck_Model::formatPercent($APPROVAL_ROW['discount'])} %</td>
                    <td class="text-end text-nowrap">{Approvals_ItemDiscountCheck_Model::formatPercent($APPROVAL_ROW['limit'])} %</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
{/strip}
