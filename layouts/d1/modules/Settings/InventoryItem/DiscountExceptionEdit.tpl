{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
    <div class="modal-dialog modal-lg discountExceptionModal">
        <div class="modal-content">
            <form id="discountExceptionForm" method="post" action="javascript:void(0);">
                <input type="hidden" name="exception_id" value="{$EXCEPTION['id']}">
                {if $EXCEPTION['id']}
                    {include file="ModalHeader.tpl"|vtemplate_path:$QUALIFIED_MODULE TITLE=vtranslate('LBL_DISCOUNT_EXCEPTION_EDIT', $QUALIFIED_MODULE)}
                {else}
                    {include file="ModalHeader.tpl"|vtemplate_path:$QUALIFIED_MODULE TITLE=vtranslate('LBL_DISCOUNT_EXCEPTION_ADD', $QUALIFIED_MODULE)}
                {/if}
                <div class="modal-body">
                    <h6 class="fw-bold">{vtranslate('LBL_DISCOUNT_EXCEPTION_SCOPE', $QUALIFIED_MODULE)}</h6>
                    <div class="row pb-3">
                        <div class="col-md-4 pb-2">
                            <select class="select2 inputElement exceptionScope" name="scope" aria-label="{vtranslate('LBL_DISCOUNT_EXCEPTION_SCOPE', $QUALIFIED_MODULE)}">
                                {foreach item=SCOPE from=$EXCEPTION_SCOPES}
                                    <option value="{$SCOPE}" {if $SCOPE eq $EXCEPTION['scope']}selected{/if}>{vtranslate('LBL_DISCOUNT_EXCEPTION_SCOPE_'|cat:strtoupper($SCOPE), $QUALIFIED_MODULE)}</option>
                                {/foreach}
                            </select>
                        </div>
                        <div class="col-md-8 pb-2 exceptionScopeValue" data-scope="account">
                            {include file="DiscountExceptionReference.tpl"|vtemplate_path:$QUALIFIED_MODULE REFERENCE_NAME='exception_account' REFERENCE_MODULE='Accounts' REFERENCE_ID=$EXCEPTION_ACCOUNT_ID REFERENCE_LABEL=$EXCEPTION_ACCOUNT_NAME}
                        </div>
                        {if !empty($EXCEPTION_GROUPS)}
                            <div class="col-md-8 pb-2 exceptionScopeValue" data-scope="group">
                                <select class="select2 inputElement exceptionGroup" name="exception_group" aria-label="{vtranslate('LBL_DISCOUNT_EXCEPTION_SCOPE_GROUP', $QUALIFIED_MODULE)}">
                                    <option value="">{vtranslate('LBL_SELECT_OPTION', 'Vtiger')}</option>
                                    {foreach item=GROUP_LABEL key=GROUP_VALUE from=$EXCEPTION_GROUPS}
                                        <option value="{Vtiger_Util_Helper::toSafeHTML($GROUP_VALUE)}" {if 'group' eq $EXCEPTION['scope'] && $GROUP_VALUE eq $EXCEPTION['scope_value']}selected{/if}>{$GROUP_LABEL|escape:'html'}</option>
                                    {/foreach}
                                </select>
                            </div>
                        {/if}
                    </div>
                    <h6 class="fw-bold">{vtranslate('LBL_DISCOUNT_EXCEPTION_TARGET', $QUALIFIED_MODULE)}</h6>
                    <div class="row pb-3">
                        <div class="col-md-4 pb-2">
                            <select class="select2 inputElement exceptionTarget" name="target" aria-label="{vtranslate('LBL_DISCOUNT_EXCEPTION_TARGET', $QUALIFIED_MODULE)}">
                                {foreach item=TARGET from=$EXCEPTION_TARGETS}
                                    <option value="{$TARGET}" {if $TARGET eq $EXCEPTION['target']}selected{/if}>{vtranslate('LBL_DISCOUNT_EXCEPTION_TARGET_'|cat:strtoupper($TARGET), $QUALIFIED_MODULE)}</option>
                                {/foreach}
                            </select>
                        </div>
                        <div class="col-md-3 pb-2 exceptionTargetModule">
                            <select class="select2 inputElement exceptionModule" name="target_module" aria-label="{vtranslate('LBL_DISCOUNT_EXCEPTION_MODULE', $QUALIFIED_MODULE)}">
                                {foreach item=ITEM_MODULE_LABEL key=ITEM_MODULE from=$EXCEPTION_ITEM_MODULES}
                                    <option value="{$ITEM_MODULE}" {if $ITEM_MODULE eq $EXCEPTION_TARGET_MODULE}selected{/if}>{$ITEM_MODULE_LABEL}</option>
                                {/foreach}
                            </select>
                        </div>
                        <div class="col-md-5 pb-2 exceptionTargetValue" data-target="item">
                            {include file="DiscountExceptionReference.tpl"|vtemplate_path:$QUALIFIED_MODULE REFERENCE_NAME='exception_item' REFERENCE_MODULE=$EXCEPTION_TARGET_MODULE REFERENCE_ID=$EXCEPTION_ITEM_ID REFERENCE_LABEL=$EXCEPTION_ITEM_NAME}
                        </div>
                        {foreach item=CATEGORY_OPTIONS key=ITEM_MODULE from=$EXCEPTION_CATEGORIES}
                            <div class="col-md-5 pb-2 exceptionTargetValue" data-target="category" data-module="{$ITEM_MODULE}">
                                {if empty($CATEGORY_OPTIONS)}
                                    <div class="form-text text-danger-emphasis">{vtranslate('LBL_DISCOUNT_EXCEPTION_NO_CATEGORY_FIELD', $QUALIFIED_MODULE)}</div>
                                {else}
                                    <select class="select2 inputElement exceptionCategory" name="exception_category_{$ITEM_MODULE}" aria-label="{vtranslate('LBL_DISCOUNT_EXCEPTION_TARGET_CATEGORY', $QUALIFIED_MODULE)}">
                                        <option value="">{vtranslate('LBL_SELECT_OPTION', 'Vtiger')}</option>
                                        {foreach item=CATEGORY_LABEL key=CATEGORY_VALUE from=$CATEGORY_OPTIONS}
                                            <option value="{Vtiger_Util_Helper::toSafeHTML($CATEGORY_VALUE)}" {if 'category' eq $EXCEPTION['target'] && $ITEM_MODULE eq $EXCEPTION['target_module'] && $CATEGORY_VALUE eq $EXCEPTION['target_value']}selected{/if}>{$CATEGORY_LABEL|escape:'html'}</option>
                                        {/foreach}
                                    </select>
                                {/if}
                            </div>
                        {/foreach}
                    </div>
                    <div class="row">
                        <div class="col-md-4 pb-3">
                            <label class="form-label" for="exceptionDiscount">{vtranslate('LBL_DISCOUNT_EXCEPTION_DISCOUNT', $QUALIFIED_MODULE)}</label>
                            <div class="input-group">
                                <input type="text" class="form-control inputElement text-end" id="exceptionDiscount" name="discount" value="{$EXCEPTION_DISCOUNT|escape:'html'}">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <div class="col-md-4 pb-3">
                            <label class="form-label" for="exceptionValidFrom">{vtranslate('LBL_DISCOUNT_EXCEPTION_VALID_FROM', $QUALIFIED_MODULE)}</label>
                            <div class="input-group inputElement">
                                <input type="text" class="dateField form-control" id="exceptionValidFrom" name="valid_from" data-date-format="{$USER_DATE_FORMAT}" value="{$EXCEPTION_VALID_FROM}" autocomplete="off">
                                <div class="input-group-addon input-group-text"><i class="fa fa-calendar"></i></div>
                            </div>
                        </div>
                        <div class="col-md-4 pb-3">
                            <label class="form-label" for="exceptionValidTo">{vtranslate('LBL_DISCOUNT_EXCEPTION_VALID_TO', $QUALIFIED_MODULE)}</label>
                            <div class="input-group inputElement">
                                <input type="text" class="dateField form-control" id="exceptionValidTo" name="valid_to" data-date-format="{$USER_DATE_FORMAT}" value="{$EXCEPTION_VALID_TO}" autocomplete="off">
                                <div class="input-group-addon input-group-text"><i class="fa fa-calendar"></i></div>
                            </div>
                        </div>
                        <div class="col-md-4 pb-3">
                            <label class="form-label" for="exceptionMinQuantity">{vtranslate('LBL_DISCOUNT_EXCEPTION_MIN_QUANTITY', $QUALIFIED_MODULE)}</label>
                            <input type="text" class="form-control inputElement text-end" id="exceptionMinQuantity" name="min_quantity" value="{$EXCEPTION_MIN_QUANTITY|escape:'html'}">
                        </div>
                        <div class="col-md-8 pb-3">
                            <label class="form-label" for="exceptionNote">{vtranslate('LBL_DISCOUNT_EXCEPTION_NOTE', $QUALIFIED_MODULE)}</label>
                            <input type="text" class="form-control inputElement" id="exceptionNote" name="note" maxlength="255" value="{$EXCEPTION_NOTE|escape:'html'}">
                        </div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="exceptionActive" name="active" value="1" {if $EXCEPTION['active']}checked{/if}>
                        <label class="form-check-label" for="exceptionActive">{vtranslate('LBL_DISCOUNT_EXCEPTION_ACTIVE', $QUALIFIED_MODULE)}</label>
                    </div>
                    <div class="form-text">{vtranslate('LBL_DISCOUNT_EXCEPTION_FORM_HELP', $QUALIFIED_MODULE)}</div>
                </div>
                <div class="modal-footer">
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col-6"><a href="#" class="btn btn-primary cancelLink" data-bs-dismiss="modal">{vtranslate('LBL_CANCEL', $QUALIFIED_MODULE)}</a></div>
                            <div class="col-6 text-end"><button type="submit" class="btn btn-primary active saveButton"><strong>{vtranslate('LBL_SAVE', $QUALIFIED_MODULE)}</strong></button></div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
{/strip}
