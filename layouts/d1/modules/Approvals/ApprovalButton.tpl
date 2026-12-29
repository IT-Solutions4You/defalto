{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    {assign var=APPROVAL value=Approvals_Process_Model::getInstance()->getState($RECORD->getId())}
    {if $APPROVAL}
        {assign var=APPROVAL_REQUEST value=$APPROVAL['request']}
        {if $APPROVAL['phase'] eq 'approved'}
            {assign var=APPROVAL_BUTTON_CLASS value='btn-outline-success'}
            {assign var=APPROVAL_BUTTON_LABEL value=vtranslate('LBL_PHASE_APPROVED', 'Approvals')}
        {elseif $APPROVAL['phase'] eq 'pending'}
            {assign var=APPROVAL_BUTTON_CLASS value='btn-outline-warning'}
            {assign var=APPROVAL_BUTTON_LABEL value=vtranslate('LBL_PHASE_PENDING', 'Approvals')}
        {elseif $APPROVAL['is_rejected']}
            {assign var=APPROVAL_BUTTON_CLASS value='btn-outline-danger'}
            {assign var=APPROVAL_BUTTON_LABEL value=vtranslate('LBL_PHASE_REJECTED', 'Approvals')}
        {elseif $APPROVAL['preview'] && !empty($APPROVAL['preview']['rows'])}
            {assign var=APPROVAL_BUTTON_CLASS value='btn-outline-warning'}
            {assign var=APPROVAL_BUTTON_LABEL value=sprintf(vtranslate('LBL_PHASE_PREPARE_OVER', 'Approvals'), count($APPROVAL['preview']['rows']))}
        {else}
            {assign var=APPROVAL_BUTTON_CLASS value='btn-outline-secondary'}
            {assign var=APPROVAL_BUTTON_LABEL value=vtranslate('LBL_PHASE_PREPARE', 'Approvals')}
        {/if}
        <div class="d-inline-block me-2 approvalsDetailInfo" data-status-field="{$APPROVAL['status_field']|escape}">
            <div class="btn-group">
                <button type="button" class="btn {$APPROVAL_BUTTON_CLASS} dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                    <i class="fa-solid fa-stamp me-2"></i>{$APPROVAL_BUTTON_LABEL|escape}
                </button>
                <div class="dropdown-menu p-3 approvalsDropdown" style="min-width: 26rem; max-width: 40rem;">
                    {if $APPROVAL['phase'] eq 'prepare'}
                        <p class="mb-2">{vtranslate('LBL_PREPARE_INFO', 'Approvals')}</p>
                        {if $APPROVAL['no_items']}
                            <div class="alert alert-info py-2 px-3 mb-2 small">
                                <i class="fa-solid fa-circle-info me-2"></i>{vtranslate('LBL_NO_ITEMS_INFO', 'Approvals')}
                            </div>
                        {/if}
                        {if !empty($APPROVAL['trigger_labels'])}
                            <p class="mb-2">{vtranslate('LBL_PREPARE_HOW_TO', 'Approvals')} <span class="fw-semibold">{implode(', ', $APPROVAL['trigger_labels'])|escape}</span></p>
                        {/if}
                        {if $APPROVAL['preview']}
                            {if !empty($APPROVAL['preview']['rows'])}
                                <div class="alert alert-warning py-2 px-3 mb-2 small">
                                    <i class="fa-solid fa-triangle-exclamation me-2"></i>{vtranslate('LBL_PREVIEW_OVER', 'Approvals')}
                                </div>
                                {include file='ApprovalRows.tpl'|vtemplate_path:'Approvals' APPROVAL_ROWS=$APPROVAL['preview']['rows']}
                            {else}
                                <p class="mb-2 small text-success">
                                    <i class="fa-solid fa-circle-check me-2"></i>{vtranslate('LBL_PREVIEW_WITHIN', 'Approvals')}
                                </p>
                            {/if}
                        {/if}
                    {elseif $APPROVAL['phase'] eq 'pending'}
                        <p class="mb-2">{vtranslate('LBL_PENDING_INFO', 'Approvals')} <span class="fw-semibold">{$APPROVAL['approvers']|escape}</span>{if !empty($APPROVAL['approver_info'])} <span class="text-secondary">({$APPROVAL['approver_info']|escape})</span>{/if}</p>
                    {/if}
                    {if !empty($APPROVAL['restricted_labels'])}
                        <p class="mb-2 small text-secondary">
                            <i class="fa-solid fa-lock me-1"></i>{vtranslate('LBL_RESTRICTED_IN_PHASE', 'Approvals')} {implode(', ', $APPROVAL['restricted_labels'])|escape}
                        </p>
                    {/if}
                    {if !empty($APPROVAL['convert_labels'])}
                        <p class="mb-2 small text-secondary">
                            <i class="fa-solid fa-lock me-1"></i>{vtranslate('LBL_CONVERT_IN_STATUS', 'Approvals')} <span class="fw-semibold">{implode(', ', $APPROVAL['convert_labels'])|escape}</span>
                        </p>
                    {/if}
                    {if $APPROVAL_REQUEST}
                        <div class="border-top pt-2 mt-2">
                            <div class="d-flex mb-1">
                                <span class="fw-semibold">{vtranslate('SINGLE_Approvals', 'Approvals')}</span>
                                {if $APPROVAL_REQUEST['url']}
                                    <a class="ms-2" href="{$APPROVAL_REQUEST['url']|escape}">{$APPROVAL_REQUEST['number']|escape}</a>
                                {else}
                                    <span class="ms-2">{$APPROVAL_REQUEST['number']|escape}</span>
                                {/if}
                                <span class="ms-auto badge text-bg-light">{$APPROVAL_REQUEST['status_label']|escape}</span>
                            </div>
                            <div class="small text-secondary mb-2">
                                {vtranslate('Requested By', 'Approvals')}: {$APPROVAL_REQUEST['requested_by']|escape}, {$APPROVAL_REQUEST['requested_time']|escape}
                            </div>
                            {if $APPROVAL['is_current'] && empty($APPROVAL_REQUEST['rows'])}
                                <div class="mb-2 approvalsReason">{$APPROVAL_REQUEST['reason']|escape|nl2br}</div>
                            {elseif $APPROVAL['is_current']}
                                <div class="small fw-semibold mb-1">{vtranslate('LBL_REASON_DISCOUNT_OVER_LIMIT', 'Approvals')}</div>
                                {include file='ApprovalRows.tpl'|vtemplate_path:'Approvals' APPROVAL_ROWS=$APPROVAL_REQUEST['rows']}
                            {/if}
                            {if $APPROVAL_REQUEST['note']}
                                <div class="mb-2"><span class="fw-semibold">{vtranslate('Requester Note', 'Approvals')}:</span> {$APPROVAL_REQUEST['note']|escape|nl2br}</div>
                            {/if}
                            {if $APPROVAL_REQUEST['decided_time'] && $APPROVAL_REQUEST['status'] neq 'Pending'}
                                <div class="small text-secondary">
                                    {if $APPROVAL_REQUEST['decided_by']}{$APPROVAL_REQUEST['decided_by']|escape}, {/if}{$APPROVAL_REQUEST['decided_time']|escape}
                                </div>
                            {/if}
                            {if $APPROVAL_REQUEST['comment']}
                                <div class="mt-1"><span class="fw-semibold">{vtranslate('Decision Comment', 'Approvals')}:</span> {$APPROVAL_REQUEST['comment']|escape|nl2br}</div>
                            {/if}
                        </div>
                    {/if}
                    {if $APPROVAL['can_decide'] || $APPROVAL['can_withdraw']}
                        <form method="post" action="index.php" class="approvalsDecisionForm border-top pt-2 mt-2"
                              data-approve-confirm="{vtranslate('LBL_APPROVE_CONFIRM', 'Approvals')|escape}"
                              data-reject-confirm="{vtranslate('LBL_REJECT_CONFIRM', 'Approvals')|escape}"
                              data-withdraw-confirm="{vtranslate('LBL_WITHDRAW_CONFIRM', 'Approvals')|escape}"
                              data-comment-required="{vtranslate('LBL_REJECT_COMMENT_REQUIRED', 'Approvals')|escape}">
                            <input type="hidden" name="module" value="Approvals"/>
                            <input type="hidden" name="action" value="Decide"/>
                            <input type="hidden" name="mode" value=""/>
                            <input type="hidden" name="sourceRecord" value="{$RECORD->getId()}"/>
                            <input type="hidden" name="approvalRequest" value="{$APPROVAL_REQUEST['id']}"/>
                            {if $APPROVAL['can_decide']}
                                <label class="form-label small fw-semibold" for="approvalsComment{$RECORD->getId()}">{vtranslate('Decision Comment', 'Approvals')}</label>
                                <textarea class="form-control mb-2" rows="2" name="comment" id="approvalsComment{$RECORD->getId()}"></textarea>
                            {/if}
                            <div class="d-flex gap-2">
                                {if $APPROVAL['can_decide']}
                                    <button type="button" class="btn btn-success approvalsDecision" data-mode="approve">
                                        <i class="fa-solid fa-check me-2"></i>{vtranslate('LBL_APPROVE', 'Approvals')}
                                    </button>
                                    <button type="button" class="btn btn-danger approvalsDecision" data-mode="reject">
                                        <i class="fa-solid fa-xmark me-2"></i>{vtranslate('LBL_REJECT', 'Approvals')}
                                    </button>
                                {/if}
                                {if $APPROVAL['can_withdraw']}
                                    <button type="button" class="btn btn-outline-secondary ms-auto approvalsDecision" data-mode="withdraw">
                                        <i class="fa-solid fa-rotate-left me-2"></i>{vtranslate('LBL_WITHDRAW', 'Approvals')}
                                    </button>
                                {/if}
                            </div>
                        </form>
                    {/if}
                </div>
            </div>
        </div>
    {/if}
{/strip}
