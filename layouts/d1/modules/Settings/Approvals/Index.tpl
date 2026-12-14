{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="approvalsSettings px-4 pb-4">
        <div class="rounded bg-body">
            <div class="container-fluid p-3 border-bottom">
                <h4 class="m-0"><i class="fa-solid fa-stamp me-2"></i>{vtranslate('LBL_APPROVALS', $QUALIFIED_MODULE)}</h4>
            </div>
            <div class="p-3">
                <p class="text-secondary">{vtranslate('LBL_APPROVALS_INTRO', $QUALIFIED_MODULE)}</p>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>{vtranslate('LBL_MODULE', $QUALIFIED_MODULE)}</th>
                                <th>{vtranslate('LBL_STATUS', $QUALIFIED_MODULE)}</th>
                                <th>{vtranslate('LBL_TRIGGER_VALUES', $QUALIFIED_MODULE)}</th>
                                <th>{vtranslate('LBL_CHECK', $QUALIFIED_MODULE)}</th>
                                <th>{vtranslate('LBL_APPROVERS', $QUALIFIED_MODULE)}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach from=$RULES key=RULE_MODULE item=RULE}
                                <tr>
                                    <td class="fw-semibold">{vtranslate($RULE_MODULE, $RULE_MODULE)}</td>
                                    <td>
                                        {if $RULE->isActive()}
                                            <span class="badge text-bg-success">{vtranslate('LBL_ACTIVE', $QUALIFIED_MODULE)}</span>
                                        {else}
                                            <span class="badge text-bg-secondary">{vtranslate('LBL_INACTIVE', $QUALIFIED_MODULE)}</span>
                                        {/if}
                                    </td>
                                    <td>
                                        {foreach from=$RULE->getConfigValue('trigger_values') item=TRIGGER_VALUE name=TRIGGERS}
                                            {vtranslate($TRIGGER_VALUE, $RULE_MODULE)|escape}{if !$smarty.foreach.TRIGGERS.last}, {/if}
                                        {/foreach}
                                    </td>
                                    <td>{vtranslate($CHECK_TYPES[$RULE->getConfigValue('check')], $QUALIFIED_MODULE)}</td>
                                    <td>{$RULE->getApproverNames()|escape}</td>
                                    <td class="text-end">
                                        <a class="btn btn-outline-secondary btn-sm" href="{$MODULE_MODEL->getEditUrl($RULE_MODULE)}">
                                            <i class="fa-solid fa-pen me-2"></i>{vtranslate('LBL_EDIT', $QUALIFIED_MODULE)}
                                        </a>
                                    </td>
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>
                <div class="alert alert-info mb-0">
                    <div class="fw-semibold mb-1">{vtranslate('LBL_HOW_IT_WORKS', $QUALIFIED_MODULE)}</div>
                    <ol class="mb-0 ps-3">
                        <li>{vtranslate('LBL_HOW_IT_WORKS_1', $QUALIFIED_MODULE)}</li>
                        <li>{vtranslate('LBL_HOW_IT_WORKS_2', $QUALIFIED_MODULE)}</li>
                        <li>{vtranslate('LBL_HOW_IT_WORKS_3', $QUALIFIED_MODULE)}</li>
                        <li>{vtranslate('LBL_HOW_IT_WORKS_4', $QUALIFIED_MODULE)}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
{/strip}
