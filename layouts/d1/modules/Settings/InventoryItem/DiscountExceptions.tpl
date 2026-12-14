{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    {if empty($DISCOUNT_EXCEPTIONS)}
        <div class="text-secondary py-3 discountExceptionsEmpty">{vtranslate('LBL_DISCOUNT_EXCEPTIONS_EMPTY', $QUALIFIED_MODULE)}</div>
    {else}
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-1 discountExceptionsTable">
                <thead>
                    <tr class="border-bottom">
                        <th class="fw-bold">{vtranslate('LBL_DISCOUNT_EXCEPTION_SCOPE', $QUALIFIED_MODULE)}</th>
                        <th class="fw-bold">{vtranslate('LBL_DISCOUNT_EXCEPTION_TARGET', $QUALIFIED_MODULE)}</th>
                        <th class="fw-bold text-end">{vtranslate('LBL_DISCOUNT_EXCEPTION_DISCOUNT', $QUALIFIED_MODULE)}</th>
                        <th class="fw-bold">{vtranslate('LBL_DISCOUNT_EXCEPTION_VALIDITY', $QUALIFIED_MODULE)}</th>
                        <th class="fw-bold text-end">{vtranslate('LBL_DISCOUNT_EXCEPTION_MIN_QUANTITY', $QUALIFIED_MODULE)}</th>
                        <th class="fw-bold">{vtranslate('LBL_DISCOUNT_EXCEPTION_NOTE', $QUALIFIED_MODULE)}</th>
                        <th class="fw-bold">{vtranslate('LBL_DISCOUNT_EXCEPTION_STATE', $QUALIFIED_MODULE)}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    {foreach item=EXCEPTION_ROW from=$DISCOUNT_EXCEPTIONS}
                        <tr class="discountExceptionRow {if 'active' neq $EXCEPTION_ROW['state']}text-secondary{/if}" data-id="{$EXCEPTION_ROW['id']}" data-active="{if $EXCEPTION_ROW['active']}1{else}0{/if}">
                            <td>
                                {if $EXCEPTION_ROW['scope_url']}
                                    <a href="{$EXCEPTION_ROW['scope_url']}" target="_blank">{$EXCEPTION_ROW['scope_label']|escape:'html'}</a>
                                {else}
                                    {$EXCEPTION_ROW['scope_label']|escape:'html'}
                                {/if}
                            </td>
                            <td>
                                {if $EXCEPTION_ROW['target_url']}
                                    <a href="{$EXCEPTION_ROW['target_url']}" target="_blank">{$EXCEPTION_ROW['target_label']|escape:'html'}</a>
                                {else}
                                    {$EXCEPTION_ROW['target_label']|escape:'html'}
                                {/if}
                            </td>
                            <td class="text-end text-nowrap fw-semibold">{$EXCEPTION_ROW['discount']|escape:'html'}</td>
                            <td class="text-nowrap {if $EXCEPTION_ROW['permanent']}text-secondary{/if}">{$EXCEPTION_ROW['validity']|escape:'html'}</td>
                            <td class="text-end">{if '' eq $EXCEPTION_ROW['min_quantity']}<span class="text-secondary">–</span>{else}{$EXCEPTION_ROW['min_quantity']|escape:'html'}{/if}</td>
                            <td style="min-width: 8rem; overflow-wrap: break-word;">{$EXCEPTION_ROW['note']|escape:'html'}</td>
                            <td class="text-nowrap">
                                {if 'active' eq $EXCEPTION_ROW['state']}
                                    <span class="badge text-bg-success">{vtranslate('LBL_DISCOUNT_EXCEPTION_STATE_ACTIVE', $QUALIFIED_MODULE)}</span>
                                {elseif 'scheduled' eq $EXCEPTION_ROW['state']}
                                    <span class="badge text-bg-info">{vtranslate('LBL_DISCOUNT_EXCEPTION_STATE_SCHEDULED', $QUALIFIED_MODULE)}</span>
                                {elseif 'expired' eq $EXCEPTION_ROW['state']}
                                    <span class="badge text-bg-secondary">{vtranslate('LBL_DISCOUNT_EXCEPTION_STATE_EXPIRED', $QUALIFIED_MODULE)}</span>
                                {else}
                                    <span class="badge text-bg-light border">{vtranslate('LBL_DISCOUNT_EXCEPTION_STATE_INACTIVE', $QUALIFIED_MODULE)}</span>
                                {/if}
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-secondary me-1 editDiscountException" title="{vtranslate('LBL_EDIT', $QUALIFIED_MODULE)}"><i class="fa fa-pencil"></i></button>
                                {if $EXCEPTION_ROW['active']}
                                    <button type="button" class="btn btn-sm btn-outline-secondary me-1 toggleDiscountException" data-active="0" title="{vtranslate('LBL_DISCOUNT_EXCEPTION_DEACTIVATE', $QUALIFIED_MODULE)}"><i class="fa fa-pause"></i></button>
                                {else}
                                    <button type="button" class="btn btn-sm btn-outline-secondary me-1 toggleDiscountException" data-active="1" title="{vtranslate('LBL_DISCOUNT_EXCEPTION_ACTIVATE', $QUALIFIED_MODULE)}"><i class="fa fa-play"></i></button>
                                {/if}
                                <button type="button" class="btn btn-sm btn-outline-danger deleteDiscountException" title="{vtranslate('LBL_DELETE', $QUALIFIED_MODULE)}"><i class="fa fa-trash"></i></button>
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    {/if}
{/strip}
