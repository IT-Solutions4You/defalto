{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="paymentsWidget">
        {if !empty($SUMMARY.payments)}
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{vtranslate('Payment No', $MODULE_NAME)}</th>
                            <th>{vtranslate('Payment Date', $MODULE_NAME)}</th>
                            <th>{vtranslate('Payment Status', $MODULE_NAME)}</th>
                            <th class="text-end">{vtranslate('Amount', $MODULE_NAME)}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach item=PAYMENT from=$SUMMARY.payments}
                            <tr>
                                <td>
                                    <a class="btn-link" href="{$PAYMENT.url}" title="{$PAYMENT.name|escape}">{$PAYMENT.number|escape}</a>
                                    {if $PAYMENT.isRefund}
                                        <span class="badge text-bg-warning ms-1">{vtranslate('LBL_REFUND', $MODULE_NAME)}</span>
                                    {/if}
                                </td>
                                <td>{$PAYMENT.date|escape}</td>
                                <td>
                                    <span class="badge {if $PAYMENT.isReceived}text-bg-success{else}text-bg-secondary{/if}">
                                        {vtranslate($PAYMENT.status, $MODULE_NAME)}
                                    </span>
                                </td>
                                <td class="text-end">{$PAYMENT.amount|escape}</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {elseif !empty($SUMMARY.sourcePayments)}
            <p class="text-body-secondary mb-2">{vtranslate('LBL_NO_DIRECT_PAYMENTS', $MODULE_NAME)}</p>
        {else}
            <p class="text-body-secondary mb-2">{vtranslate('LBL_NO_PAYMENTS', $MODULE_NAME)}</p>
        {/if}
        {if !empty($SUMMARY.sourcePayments)}
            <ul class="list-unstyled mb-0 pt-2">
                {foreach item=SOURCE_PAYMENT from=$SUMMARY.sourcePayments}
                    <li class="d-flex justify-content-between">
                        <span>{vtranslate($SOURCE_PAYMENT.label, $MODULE_NAME)} <a class="btn-link" href="{$SOURCE_PAYMENT.url}">{$SOURCE_PAYMENT.number|escape}</a></span>
                        <span>{$SOURCE_PAYMENT.amount|escape}</span>
                    </li>
                    {if $SOURCE_PAYMENT.deducted neq ''}
                        <li class="d-flex justify-content-between ps-3 text-body-secondary">
                            <span>{vtranslate('LBL_ADVANCE_DEDUCTED', $MODULE_NAME)}</span>
                            <span>{$SOURCE_PAYMENT.deducted|escape}</span>
                        </li>
                        <li class="d-flex justify-content-between ps-3 text-body-secondary">
                            <span>{vtranslate('LBL_ADVANCE_COUNTED', $MODULE_NAME)}</span>
                            <span>{$SOURCE_PAYMENT.counted|escape}</span>
                        </li>
                    {/if}
                {/foreach}
            </ul>
        {/if}
        {if $SUMMARY.isIntegrated}
            <div class="d-flex flex-wrap gap-3 justify-content-end pt-3">
                {if $SUMMARY.total neq ''}
                    <span>{vtranslate('LBL_TOTAL_AMOUNT', $MODULE_NAME)}: <strong>{$SUMMARY.total|escape}</strong></span>
                {/if}
                {if $SUMMARY.paid neq ''}
                    <span>{vtranslate('LBL_PAID_AMOUNT', $MODULE_NAME)}: <strong>{$SUMMARY.paid|escape}</strong></span>
                {/if}
                {if $SUMMARY.balance neq ''}
                    <span>{vtranslate('LBL_BALANCE', $MODULE_NAME)}: <strong>{$SUMMARY.balance|escape}</strong></span>
                {/if}
                {if $SUMMARY.expected neq ''}
                    <span>{vtranslate('LBL_EXPECTED_AMOUNT', $MODULE_NAME)}: <strong>{$SUMMARY.expected|escape}</strong></span>
                {/if}
            </div>
        {else}
            <p class="text-body-secondary mb-0">{vtranslate('LBL_INTEGRATION_INACTIVE', $MODULE_NAME)}</p>
        {/if}
    </div>
{/strip}
