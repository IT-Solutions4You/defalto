{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    {assign var=IS_ITEM_DISCOUNT value=($CONFIG['check'] eq 'ItemDiscount')}
    <div class="approvalsSettings px-4 pb-4">
        <form method="post" action="index.php" id="approvalsRuleForm">
            <input type="hidden" name="module" value="Approvals"/>
            <input type="hidden" name="parent" value="Settings"/>
            <input type="hidden" name="action" value="Save"/>
            <input type="hidden" name="sourceModule" value="{$SOURCE_MODULE|escape}"/>
            <div class="rounded bg-body">
                <div class="container-fluid p-3 border-bottom d-flex align-items-center">
                    <h4 class="m-0"><i class="fa-solid fa-stamp me-2"></i>{vtranslate('LBL_APPROVALS', $QUALIFIED_MODULE)} – {vtranslate($SOURCE_MODULE, $SOURCE_MODULE)}</h4>
                    <div class="ms-auto d-flex gap-2">
                        <a class="btn btn-outline-secondary" href="{$MODULE_MODEL->getDefaultUrl()}">{vtranslate('LBL_CANCEL', $QUALIFIED_MODULE)}</a>
                        <button type="submit" class="btn btn-primary">{vtranslate('LBL_SAVE', $QUALIFIED_MODULE)}</button>
                    </div>
                </div>
                <div class="p-3">
                    <h5>{vtranslate('LBL_SECTION_BASIC', $QUALIFIED_MODULE)}</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-lg-4">
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" role="switch" id="approvalsActive" name="active" value="1" {if $RULE->isActive()}checked{/if}/>
                                <label class="form-check-label" for="approvalsActive">{vtranslate('LBL_RULE_ACTIVE', $QUALIFIED_MODULE)}</label>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="approvalsValidFrom">{vtranslate('LBL_VALID_FROM', $QUALIFIED_MODULE)}</label>
                            <input class="form-control" type="date" id="approvalsValidFrom" name="valid_from" value="{$CONFIG['valid_from']|escape}"/>
                            <div class="form-text">{vtranslate('LBL_VALID_FROM_INFO', $QUALIFIED_MODULE)}</div>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="approvalsApprovers">{vtranslate('LBL_APPROVERS', $QUALIFIED_MODULE)}</label>
                            <select class="form-select select2" multiple="multiple" id="approvalsApprovers" name="approvers[]">
                                {foreach from=$USERS key=USER_ID item=USER_NAME}
                                    <option value="{$USER_ID}" {if in_array((string)$USER_ID, $CONFIG['approvers'])}selected{/if}>{$USER_NAME|escape}</option>
                                {/foreach}
                            </select>
                            <div class="form-text">{vtranslate('LBL_APPROVERS_INFO', $QUALIFIED_MODULE)}</div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="approvalsNotify" name="notify" value="1" {if $CONFIG['notify']}checked{/if}/>
                                <label class="form-check-label" for="approvalsNotify">{vtranslate('LBL_NOTIFY', $QUALIFIED_MODULE)}</label>
                            </div>
                        </div>
                    </div>

                    <h5>{vtranslate('LBL_SECTION_STATUS', $QUALIFIED_MODULE)}</h5>
                    <p class="text-secondary">{vtranslate('LBL_SECTION_STATUS_INFO', $QUALIFIED_MODULE)}</p>
                    <div class="row g-3 mb-4">
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="approvalsStatusField">{vtranslate('LBL_STATUS_FIELD', $QUALIFIED_MODULE)}</label>
                            <select class="form-select approvalsReloadField" id="approvalsStatusField" name="status_field">
                                {foreach from=$STATUS_FIELDS key=FIELD_NAME item=FIELD_LABEL}
                                    <option value="{$FIELD_NAME|escape}" {if $FIELD_NAME eq $CONFIG['status_field']}selected{/if}>{$FIELD_LABEL|escape}</option>
                                {/foreach}
                            </select>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="approvalsTriggerValues">{vtranslate('LBL_TRIGGER_VALUES', $QUALIFIED_MODULE)}</label>
                            <select class="form-select select2" multiple="multiple" id="approvalsTriggerValues" name="trigger_values[]">
                                {foreach from=$STATUS_VALUES key=STATUS_VALUE item=STATUS_LABEL}
                                    <option value="{$STATUS_VALUE|escape}" {if in_array($STATUS_VALUE, $CONFIG['trigger_values'])}selected{/if}>{$STATUS_LABEL|escape}</option>
                                {/foreach}
                            </select>
                            <div class="form-text">{vtranslate('LBL_TRIGGER_VALUES_INFO', $QUALIFIED_MODULE)}</div>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="approvalsRequiredValues">{vtranslate('LBL_REQUIRED_VALUES', $QUALIFIED_MODULE)}</label>
                            <select class="form-select select2" multiple="multiple" id="approvalsRequiredValues" name="required_values[]">
                                {foreach from=$STATUS_VALUES key=STATUS_VALUE item=STATUS_LABEL}
                                    <option value="{$STATUS_VALUE|escape}" {if in_array($STATUS_VALUE, $CONFIG['required_values'])}selected{/if}>{$STATUS_LABEL|escape}</option>
                                {/foreach}
                            </select>
                            <div class="form-text">{vtranslate('LBL_REQUIRED_VALUES_INFO', $QUALIFIED_MODULE)}</div>
                        </div>
                        {foreach from=['pending_value', 'approved_value', 'rejected_value'] item=VALUE_KEY}
                            <div class="col-lg-4">
                                <label class="form-label fw-semibold" for="approvals_{$VALUE_KEY}">{vtranslate('LBL_'|cat:strtoupper($VALUE_KEY), $QUALIFIED_MODULE)}</label>
                                <select class="form-select" id="approvals_{$VALUE_KEY}" name="{$VALUE_KEY}">
                                    <option value="">{vtranslate('LBL_KEEP_STATUS', $QUALIFIED_MODULE)}</option>
                                    {foreach from=$STATUS_VALUES key=STATUS_VALUE item=STATUS_LABEL}
                                        <option value="{$STATUS_VALUE|escape}" {if $STATUS_VALUE eq $CONFIG[$VALUE_KEY]}selected{/if}>{$STATUS_LABEL|escape}</option>
                                    {/foreach}
                                </select>
                                <div class="form-text">{vtranslate('LBL_'|cat:strtoupper($VALUE_KEY)|cat:'_INFO', $QUALIFIED_MODULE)}</div>
                            </div>
                        {/foreach}
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="approvalsInitialValue">{vtranslate('LBL_INITIAL_VALUE', $QUALIFIED_MODULE)}</label>
                            <select class="form-select" id="approvalsInitialValue" name="initial_value">
                                <option value="">{vtranslate('LBL_ANY_STATUS', $QUALIFIED_MODULE)}</option>
                                {foreach from=$STATUS_VALUES key=STATUS_VALUE item=STATUS_LABEL}
                                    <option value="{$STATUS_VALUE|escape}" {if $STATUS_VALUE eq $CONFIG['initial_value']}selected{/if}>{$STATUS_LABEL|escape}</option>
                                {/foreach}
                            </select>
                            <div class="form-text">{vtranslate('LBL_INITIAL_VALUE_INFO', $QUALIFIED_MODULE)}</div>
                        </div>
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="approvalsConvertValues">{vtranslate('LBL_CONVERT_VALUES', $QUALIFIED_MODULE)}</label>
                            <select class="form-select select2" multiple="multiple" id="approvalsConvertValues" name="convert_values[]">
                                {foreach from=$STATUS_VALUES key=STATUS_VALUE item=STATUS_LABEL}
                                    <option value="{$STATUS_VALUE|escape}" {if in_array($STATUS_VALUE, (array)$CONFIG['convert_values'])}selected{/if}>{$STATUS_LABEL|escape}</option>
                                {/foreach}
                            </select>
                            <div class="form-text">{vtranslate('LBL_CONVERT_VALUES_INFO', $QUALIFIED_MODULE)}</div>
                        </div>
                    </div>
                    <p class="text-secondary small">{vtranslate('LBL_SYSTEM_VALUES_INFO', $QUALIFIED_MODULE)}</p>

                    <h5>{vtranslate('LBL_SECTION_CHECK', $QUALIFIED_MODULE)}</h5>
                    <div class="row g-3 mb-3">
                        <div class="col-lg-4">
                            <label class="form-label fw-semibold" for="approvalsCheck">{vtranslate('LBL_CHECK', $QUALIFIED_MODULE)}</label>
                            <select class="form-select" id="approvalsCheck" name="check">
                                {foreach from=$CHECK_TYPES key=CHECK_TYPE item=CHECK_LABEL}
                                    <option value="{$CHECK_TYPE}" {if $CHECK_TYPE eq $CONFIG['check']}selected{/if}>{vtranslate($CHECK_LABEL, $QUALIFIED_MODULE)}</option>
                                {/foreach}
                            </select>
                        </div>
                        <div class="col-lg-8 form-text align-self-end">{vtranslate('LBL_CHECK_INFO', $QUALIFIED_MODULE)}</div>
                    </div>
                    <div class="approvalsItemDiscount mb-4 {if !$IS_ITEM_DISCOUNT}d-none{/if}">
                        <p class="text-secondary mb-2">{vtranslate('LBL_ITEM_DISCOUNT_INFO', $QUALIFIED_MODULE)}</p>
                        <p class="text-secondary mb-2">{vtranslate('LBL_ITEM_DISCOUNT_LIMITS_INFO', $QUALIFIED_MODULE)}</p>
                        <p class="text-secondary mb-2">{vtranslate('LBL_ZERO_PRICE_INFO', $QUALIFIED_MODULE)}</p>
                        <a class="btn btn-outline-secondary btn-sm" href="{$MODULE_MODEL->getDiscountSettingsUrl()}">
                            <i class="fa-solid fa-table-cells me-2"></i>{vtranslate('LBL_DISCOUNT_MATRIX_LINK', $QUALIFIED_MODULE)}
                        </a>
                    </div>

                    <h5>{vtranslate('LBL_SECTION_RESTRICTIONS', $QUALIFIED_MODULE)}</h5>
                    <p class="text-secondary">{vtranslate('LBL_SECTION_RESTRICTIONS_INFO', $QUALIFIED_MODULE)}</p>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>{vtranslate('LBL_ACTION', $QUALIFIED_MODULE)}</th>
                                    {foreach from=$PHASES item=PHASE}
                                        <th class="text-center">{vtranslate('LBL_PHASE_'|cat:strtoupper($PHASE), 'Approvals')}</th>
                                    {/foreach}
                                </tr>
                            </thead>
                            <tbody>
                                {foreach from=$ACTIONS key=ACTION item=ACTION_LABEL}
                                    <tr>
                                        <td>{$ACTION_LABEL|escape}</td>
                                        {foreach from=$PHASES item=PHASE}
                                            <td class="text-center">
                                                <input class="form-check-input" type="checkbox" name="restrictions[{$PHASE}][]" value="{$ACTION}"
                                                       {if in_array($ACTION, (array)$CONFIG['restrictions'][$PHASE])}checked{/if}/>
                                            </td>
                                        {/foreach}
                                    </tr>
                                {/foreach}
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </form>
    </div>
{/strip}
