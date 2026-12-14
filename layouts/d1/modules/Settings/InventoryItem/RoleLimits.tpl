{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <table class="table table-borderless align-middle mb-1 roleLimitsTable">
        <thead>
        <tr class="border-bottom">
            <th class="fw-bold">{vtranslate('LBL_ROLE', $QUALIFIED_MODULE)}</th>
            <th class="fw-bold">{vtranslate('LBL_ROLE_OWN_LIMIT', $QUALIFIED_MODULE)}</th>
            <th class="fw-bold">{vtranslate('LBL_ROLE_APPROVE_LIMIT', $QUALIFIED_MODULE)}</th>
            <th class="fw-bold">{vtranslate('LBL_ROLE_SETTINGS_SOURCE', $QUALIFIED_MODULE)}</th>
        </tr>
        </thead>
        <tbody>
        {foreach item=ROLE_LIMIT from=$ROLE_LIMITS}
            {assign var=SETTINGS value=$ROLE_LIMIT['settings']}
            <tr class="roleLimitRow {if empty($ROLE_LIMIT['own'])}text-secondary{/if}" data-roleid="{Vtiger_Util_Helper::toSafeHTML($ROLE_LIMIT['roleid'])}" data-own="{if empty($ROLE_LIMIT['own'])}0{else}1{/if}">
                <td style="padding-left: {$ROLE_LIMIT['depth'] * 1.5 + 0.5}rem">
                    <i class="fa-solid fa-user-tie me-2"></i>{$ROLE_LIMIT['name']|escape:'html'}
                </td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <select class="form-select form-select-sm w-auto roleOwnMode {if empty($ROLE_LIMIT['own'])}text-secondary{/if}" aria-label="{vtranslate('LBL_ROLE_OWN_LIMIT', $QUALIFIED_MODULE)} – {$ROLE_LIMIT['name']|escape:'html'}">
                            {foreach item=MODE_LABEL key=MODE from=$ROLE_OWN_MODES}
                                <option value="{$MODE}" {if $SETTINGS['own_mode'] eq $MODE}selected{/if}>{vtranslate($MODE_LABEL, $QUALIFIED_MODULE)}</option>
                            {/foreach}
                        </select>
                        <span class="roleOwnPlusWrap text-nowrap {if $SETTINGS['own_mode'] neq 'matrix_plus'}d-none{/if}">
                            <input type="number" min="0" max="100" step="0.01" class="form-control form-control-sm d-inline-block w-auto roleOwnPlus" value="{$SETTINGS['own_plus']}" aria-label="{vtranslate('LBL_ROLE_PERCENTAGE_POINTS', $QUALIFIED_MODULE)}">
                            <span class="ms-1">{vtranslate('LBL_ROLE_PERCENTAGE_POINTS', $QUALIFIED_MODULE)}</span>
                        </span>
                    </div>
                </td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <select class="form-select form-select-sm w-auto roleApproveMode {if empty($ROLE_LIMIT['own'])}text-secondary{/if}" aria-label="{vtranslate('LBL_ROLE_APPROVE_LIMIT', $QUALIFIED_MODULE)} – {$ROLE_LIMIT['name']|escape:'html'}">
                            {foreach item=MODE_LABEL key=MODE from=$ROLE_APPROVE_MODES}
                                <option value="{$MODE}" {if $SETTINGS['approve_mode'] eq $MODE}selected{/if}>{vtranslate($MODE_LABEL, $QUALIFIED_MODULE)}</option>
                            {/foreach}
                        </select>
                        <span class="roleApprovePlusWrap text-nowrap {if $SETTINGS['approve_mode'] neq 'matrix_plus'}d-none{/if}">
                            <input type="number" min="0" max="100" step="0.01" class="form-control form-control-sm d-inline-block w-auto roleApprovePlus" value="{$SETTINGS['approve_plus']}" aria-label="{vtranslate('LBL_ROLE_PERCENTAGE_POINTS', $QUALIFIED_MODULE)}">
                            <span class="ms-1">{vtranslate('LBL_ROLE_PERCENTAGE_POINTS', $QUALIFIED_MODULE)}</span>
                        </span>
                    </div>
                </td>
                <td class="text-nowrap">
                    <span class="roleLimitOwnLabel {if empty($ROLE_LIMIT['own'])}d-none{/if}">{vtranslate('LBL_ROLE_OWN_SETTINGS', $QUALIFIED_MODULE)}</span>
                    <button type="button" class="btn btn-link btn-sm p-0 ms-2 roleLimitReset {if empty($ROLE_LIMIT['own'])}d-none{/if}" title="{vtranslate('LBL_ROLE_RESET', $QUALIFIED_MODULE)}" aria-label="{vtranslate('LBL_ROLE_RESET', $QUALIFIED_MODULE)}"><i class="fa fa-undo"></i></button>
                    <span class="roleLimitInheritLabel {if !empty($ROLE_LIMIT['own'])}d-none{/if}">
                        {if empty($ROLE_LIMIT['own'])}
                            {if $ROLE_LIMIT['source_name'] neq ''}
                                {sprintf(vtranslate('LBL_ROLE_INHERITS_FROM', $QUALIFIED_MODULE), $ROLE_LIMIT['source_name'])|escape:'html'}
                            {else}
                                {vtranslate('LBL_ROLE_DEFAULT', $QUALIFIED_MODULE)}
                            {/if}
                        {else}
                            {vtranslate('LBL_ROLE_INHERITS_FROM_PARENT', $QUALIFIED_MODULE)}
                        {/if}
                    </span>
                </td>
            </tr>
        {/foreach}
        </tbody>
    </table>
{/strip}
