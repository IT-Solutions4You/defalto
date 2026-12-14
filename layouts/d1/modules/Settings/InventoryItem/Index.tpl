{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

{assign var=ACTIVE_TAB value='fields'}
{if isset($smarty.request.mode) && ($smarty.request.mode eq 'decimals' || $smarty.request.mode eq 'conversions' || $smarty.request.mode eq 'block' || $smarty.request.mode eq 'discounts')}
    {assign var=ACTIVE_TAB value=$smarty.request.mode}
{/if}
{if isset($smarty.request.tab) && $smarty.request.tab eq 'discounts'}
    {assign var=ACTIVE_TAB value='discounts'}
{/if}
{if isset($smarty.request.tab) && $smarty.request.tab eq 'roleLimits' && $ROLE_LIMITS_AVAILABLE}
    {assign var=ACTIVE_TAB value='roleLimits'}
{/if}
<div class="listViewPageDiv detailViewContainer px-4 pb-4" id="listViewContent">
    <div class="bg-body rounded" id="InventoryItemsContainer">
        <div class="p-3 border-bottom">
            <h4 class="m-0">{vtranslate('LBL_FIELDS_IN_ITEMS_BLOCK',$QUALIFIED_MODULE)}</h4>
        </div>
        <div class="contents tabbable pt-3">
            <ul class="nav nav-tabs massEditTabs border-bottom">
                <li class="tab-item blockTab {if $ACTIVE_TAB eq 'block'}active{/if} ms-3">
                    <a class="nav-link {if $ACTIVE_TAB eq 'block'}active{/if}" data-bs-toggle="tab" href="#block">
                        <strong>{vtranslate('LBL_PRODUCT_BLOCK', $QUALIFIED_MODULE)}</strong>
                    </a>
                </li>
                <li class="tab-item fieldsTab {if $ACTIVE_TAB eq 'fields'}active{/if} ms-3">
                    <a class="nav-link {if $ACTIVE_TAB eq 'fields'}active{/if}" data-bs-toggle="tab" href="#fields">
                        <strong>{vtranslate('Fields', $QUALIFIED_MODULE)}</strong>
                    </a>
                </li>
                <li class="tab-item decimalsTab {if $ACTIVE_TAB eq 'decimals'}active{/if} ms-3">
                    <a class="nav-link {if $ACTIVE_TAB eq 'decimals'}active{/if}" data-bs-toggle="tab" href="#decimals">
                        <strong>{vtranslate('Decimals', $QUALIFIED_MODULE)}</strong>
                    </a>
                </li>
                <li class="tab-item conversionsTab {if $ACTIVE_TAB eq 'conversions'}active{/if} ms-3">
                    <a class="nav-link {if $ACTIVE_TAB eq 'conversions'}active{/if}" data-bs-toggle="tab" href="#conversions">
                        <strong>{vtranslate('LBL_CONVERSIONS', $QUALIFIED_MODULE)}</strong>
                    </a>
                </li>
                <li class="tab-item discountsTab {if $ACTIVE_TAB eq 'discounts'}active{/if} ms-3">
                    <a class="nav-link {if $ACTIVE_TAB eq 'discounts'}active{/if}" data-bs-toggle="tab" href="#discounts">
                        <strong>{vtranslate('LBL_DISCOUNTS', $QUALIFIED_MODULE)}</strong>
                    </a>
                </li>
                {if $ROLE_LIMITS_AVAILABLE}
                    <li class="tab-item roleLimitsTab {if $ACTIVE_TAB eq 'roleLimits'}active{/if} ms-3">
                        <a class="nav-link {if $ACTIVE_TAB eq 'roleLimits'}active{/if}" data-bs-toggle="tab" href="#roleLimits">
                            <strong>{vtranslate('LBL_ROLE_LIMITS', $QUALIFIED_MODULE)}</strong>
                        </a>
                    </li>
                {/if}
            </ul>
            <div class="tab-content layoutContent pb-3 overflowVisible">
                <div class="tab-pane {if $ACTIVE_TAB eq 'block'}active{/if}" id="block">
                    <form name="productBlockForm" id="productBlockForm" method="POST">
                        <input type="hidden" name="module" value="InventoryItem">
                        <input type="hidden" name="parent" value="Settings">
                        <input type="hidden" name="action" value="BlockSave">
                        <div class="detailViewInfo container-fluid pt-3 px-3">
                            <div class="row form-group">
                                <div class="col-sm-3 control-label fieldLabel pb-3">
                                    <label class="fieldLabel">{vtranslate('LBL_PRODUCT_BLOCK_TYPE', $QUALIFIED_MODULE)}</label>
                                </div>
                                <div class="fieldValue col-sm-6 pb-3">
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="radio" name="productBlockType" id="productBlockStandard" value="standard" {if !$SIMPLIFIED_BLOCK}checked{/if}>
                                        <label class="form-check-label" for="productBlockStandard">
                                            <strong>{vtranslate('LBL_PRODUCT_BLOCK_STANDARD', $QUALIFIED_MODULE)}</strong>
                                            <span class="d-block text-secondary">{vtranslate('LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION', $QUALIFIED_MODULE)}</span>
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="productBlockType" id="productBlockSimplified" value="simplified" {if $SIMPLIFIED_BLOCK}checked{/if}>
                                        <label class="form-check-label" for="productBlockSimplified">
                                            <strong>{vtranslate('LBL_PRODUCT_BLOCK_SIMPLIFIED', $QUALIFIED_MODULE)}</strong>
                                            <span class="d-block text-secondary">{vtranslate('LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION', $QUALIFIED_MODULE)}</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="container-fluid py-3">
                            <div class="row">
                                <div class="col text-center"><button type="submit" class="btn btn-primary active saveButton">{vtranslate('LBL_SAVE', $MODULE)}</button></div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="tab-pane {if $ACTIVE_TAB eq 'fields'}active{/if}" id="fields">
                    <form name="inventoryItemFields" id="inventoryItemFields" method="POST">
                        <input type="hidden" name="module" value="InventoryItem">
                        <input type="hidden" name="parent" value="Settings">
                        <input type="hidden" name="action" value="FieldsSave">
                    <div class="detailViewInfo container-fluid pt-3 px-3">
                        {if $SIMPLIFIED_BLOCK}
                            {* The simplified product block has fixed columns, the fields are shown but cannot be changed *}
                            <div class="alert alert-info mb-3 fieldsLockedMessage">{vtranslate('LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK', $QUALIFIED_MODULE)}</div>
                        {/if}
                        <div class="row form-group align-items-center">
                            <div class="col-sm-3 control-label fieldLabel pb-3">
                                <label class="fieldLabel ">{vtranslate('LBL_SELECT_MODULE',$QUALIFIED_MODULE)}</label>
                            </div>
                            <div class="fieldValue col-sm-6 pb-3">
                                <select class="select2 inputElement" id="selectedModule" name="selectedModule">
                                    <option value="0">{vtranslate('LBL_GENERAL_SETTING',$QUALIFIED_MODULE)}</option>
                                    {foreach item=INVENTORY_MODULE_NAME key=INVENTORY_MODULE_ID from=$SUPPORTED_MODULES}
                                        <option {if $SELECTED_MODULE eq $INVENTORY_MODULE_ID} selected="" {/if} value="{$INVENTORY_MODULE_ID}">{vtranslate($INVENTORY_MODULE_NAME, $INVENTORY_MODULE_NAME)}</option>
                                    {/foreach}
                                </select>
                            </div>
                        </div>
                        <div class="row form-group align-items-center">
                            <div class="col-sm-3 control-label fieldLabel pb-3">
                                <label class="fieldLabel ">{vtranslate('LBL_SELECT_VISIBLE_FIELDS',$QUALIFIED_MODULE)}</label>
                            </div>
                            <div class="fieldValue col-sm-6 pb-3">
                                <select class="select2 form-control" id="selectedFields" multiple name="selectedFields[]"{if $SIMPLIFIED_BLOCK} disabled{/if}>
                                    {foreach key=FIELD_KEY item=FIELD_MODEL from=$FIELD_MODEL_LIST}
                                        <option value="{$FIELD_KEY}" data-id="{$FIELD_KEY}" {if in_array($FIELD_KEY,$SELECTED_FIELDS)} selected {/if}>
                                            {vtranslate($FIELD_MODEL->get('label'),$MODULE_NAME)}
                                        </option>
                                    {/foreach}
                                </select>
                                <input type="hidden" name="columnslist" value='{Vtiger_Functions::jsonEncode($SELECTED_FIELDS)}' />
                                <input id="mandatoryFieldsList" type="hidden" value='{Vtiger_Util_Helper::toSafeHTML(ZEND_JSON::encode($MANDATORY_FIELDS))}' />
                            </div>
                        </div>
                    </div>
                    {if !$SIMPLIFIED_BLOCK}
                    <div class="container-fluid py-3">
                        <div class="row">
                            <div class="col text-end"><a class="btn btn-primary cancelLink" data-bs-dismiss="modal" href="#">{vtranslate('LBL_CANCEL', $MODULE)}</a></div>
                            <div class="col"><button type="submit" class="btn btn-primary active saveButton">{vtranslate('LBL_SAVE', $MODULE)}</button></div>
                        </div>
                    </div>
                    {/if}
                    </form>
                </div>
                <div class="tab-pane {if $ACTIVE_TAB eq 'decimals'}active{/if}" id="decimals">
                    <form name="decimalsForm" id="decimalsForm" method="POST">
                        <input type="hidden" name="module" value="InventoryItem">
                        <input type="hidden" name="parent" value="Settings">
                        <input type="hidden" name="action" value="DecimalsSave">
                        <div class="detailViewInfo container-fluid pt-3 px-3">
                            <div class="row form-group align-items-center">
                                <div class="col-sm-3 control-label fieldLabel pb-3">
                                    <label class="fieldLabel ">{vtranslate('Number of decimal places in field "Quantity"', $QUALIFIED_MODULE)}</label>
                                </div>
                                <div class="fieldValue col-sm-6 pb-3">
                                    <select class="select2 inputElement" id="quantityDecimals" name="quantityDecimals">
                                        {for $places=0 to 4}
                                            <option value="{$places}" {if $DECIMALS.quantity eq $places}selected="selected"{/if}>{$places}</option>
                                        {/for}
                                    </select>
                                </div>
                            </div>
                            <div class="row form-group align-items-center">
                                <div class="col-sm-3 control-label fieldLabel pb-3">
                                    <label class="fieldLabel ">{vtranslate('Number of decimal places in field "Unit Price"', $QUALIFIED_MODULE)}</label>
                                </div>
                                <div class="fieldValue col-sm-6 pb-3">
                                    <select class="select2 inputElement" id="priceDecimals" name="priceDecimals">
                                        {for $places=0 to 4}
                                            <option value="{$places}" {if $DECIMALS.price eq $places}selected="selected"{/if}>{$places}</option>
                                        {/for}
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="container-fluid py-3">
                            <div class="row">
                                <div class="col text-end"><a class="btn btn-primary cancelLink" data-bs-dismiss="modal" href="#">{vtranslate('LBL_CANCEL', $MODULE)}</a></div>
                                <div class="col"><button type="submit" class="btn btn-primary active saveButton">{vtranslate('LBL_SAVE', $MODULE)}</button></div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="tab-pane {if $ACTIVE_TAB eq 'conversions'}active{/if}" id="conversions">
                    <form name="conversionsForm" id="conversionsForm" method="POST">
                        <input type="hidden" name="module" value="InventoryItem">
                        <input type="hidden" name="parent" value="Settings">
                        <input type="hidden" name="action" value="ConversionsSave">
                        <div class="detailViewInfo container-fluid pt-3 px-3">
                            <p class="text-secondary">{vtranslate('LBL_CONVERSIONS_DESCRIPTION', $QUALIFIED_MODULE)}</p>
                            <div class="table-responsive">
                                <table class="table align-middle conversionsTable">
                                    <thead>
                                        <tr>
                                            <th>{vtranslate('LBL_CONVERSION', $QUALIFIED_MODULE)}</th>
                                            <th class="text-center">{vtranslate('LBL_CONVERSION_USE_MODAL', $QUALIFIED_MODULE)}</th>
                                            <th>{vtranslate('LBL_CONVERSION_ITEM_COLUMNS', $QUALIFIED_MODULE)}</th>
                                            <th>{vtranslate('LBL_CONVERSION_HEADER_FIELDS', $QUALIFIED_MODULE)}</th>
                                            <th class="text-center">{vtranslate('LBL_CONVERSION_MAPPING', $QUALIFIED_MODULE)}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {foreach item=CONVERSION from=$CONVERSIONS}
                                            <tr class="conversionRow">
                                                <td>
                                                    <strong>{$CONVERSION.sourceLabel}</strong> <i class="fa fa-arrow-right mx-1 text-secondary"></i> <strong>{$CONVERSION.targetLabel}</strong>
                                                    <input type="hidden" name="conversions[{$CONVERSION.id}][id]" value="{$CONVERSION.id}">
                                                </td>
                                                <td class="text-center">
                                                    <input type="checkbox" class="form-check-input conversionUseModal" name="conversions[{$CONVERSION.id}][use_modal]" value="1" {if $CONVERSION.useModal}checked{/if}>
                                                </td>
                                                <td style="min-width: 200px;">
                                                    <select class="select2 form-control conversionColumns" multiple name="conversions[{$CONVERSION.id}][columns][]">
                                                        {foreach item=COLUMN_NAME from=$CONVERSION_COLUMNS}
                                                            <option value="{$COLUMN_NAME}" {if in_array($COLUMN_NAME, $CONVERSION.columns)}selected{/if}>{vtranslate($FIELD_MODEL_LIST[$COLUMN_NAME]->get('label'), 'InventoryItem')}</option>
                                                        {/foreach}
                                                    </select>
                                                </td>
                                                <td style="min-width: 260px;">
                                                    <select class="select2 form-control conversionHeaderFields" multiple name="conversions[{$CONVERSION.id}][header_fields][]">
                                                        {foreach key=FIELD_NAME item=FIELD_LABEL from=$CONVERSION.headerFieldOptions}
                                                            <option value="{$FIELD_NAME}" {if in_array($FIELD_NAME, $CONVERSION.headerFields)}selected{/if}>{$FIELD_LABEL}</option>
                                                        {/foreach}
                                                    </select>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm editConversionMapping" data-conversion-id="{$CONVERSION.id}"><i class="fa fa-pencil"></i> {vtranslate('LBL_CONVERSION_MAPPING_EDIT', $QUALIFIED_MODULE)}</button>
                                                </td>
                                            </tr>
                                        {foreachelse}
                                            <tr><td colspan="5" class="text-secondary">{vtranslate('LBL_NO_CONVERSIONS', $QUALIFIED_MODULE)}</td></tr>
                                        {/foreach}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="container-fluid py-3">
                            <div class="row">
                                <div class="col text-center"><button type="submit" class="btn btn-primary active saveButton">{vtranslate('LBL_SAVE', $MODULE)}</button></div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="tab-pane {if $ACTIVE_TAB eq 'discounts'}active{/if}" id="discounts">
                    <form name="discountsForm" id="discountsForm" method="POST">
                        <div class="detailViewInfo container-fluid pt-3 px-3">
                            <h5>{vtranslate('LBL_DISCOUNT_FIELDS', $QUALIFIED_MODULE)}</h5>
                            <div class="row">
                                {foreach item=FIELD_LABEL key=FIELD_KEY from=['product_field' => 'LBL_DISCOUNT_PRODUCT_FIELD', 'service_field' => 'LBL_DISCOUNT_SERVICE_FIELD', 'account_field' => 'LBL_DISCOUNT_ACCOUNT_FIELD']}
                                    <div class="col-md-4 pb-3">
                                        <label class="fieldLabel form-label" for="discount_{$FIELD_KEY}">{vtranslate($FIELD_LABEL, $QUALIFIED_MODULE)}</label>
                                        <select class="select2 inputElement discountField" id="discount_{$FIELD_KEY}" name="{$FIELD_KEY}">
                                            <option value="">{vtranslate('LBL_DISCOUNT_NO_FIELD', $QUALIFIED_MODULE)}</option>
                                            {foreach item=OPTION_LABEL key=OPTION_NAME from=$DISCOUNT_FIELD_OPTIONS[$FIELD_KEY]}
                                                <option value="{$OPTION_NAME}" {if $DISCOUNT_FIELDS[$FIELD_KEY] eq $OPTION_NAME}selected{/if}>{$OPTION_LABEL}</option>
                                            {/foreach}
                                        </select>
                                    </div>
                                {/foreach}
                            </div>
                            <h5 class="pt-2">{vtranslate('LBL_DISCOUNT_MODULES', $QUALIFIED_MODULE)}</h5>
                            <div class="pb-3">
                                <table class="table table-borderless align-middle mb-1 discountModulesTable">
                                    <thead>
                                    <tr class="border-bottom">
                                        <th class="fw-bold w-25">{vtranslate('LBL_DISCOUNT_DOCUMENT', $QUALIFIED_MODULE)}</th>
                                        <th class="fw-bold">{vtranslate('LBL_DISCOUNT_LOCKED_STATES', $QUALIFIED_MODULE)}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    {foreach item=DISCOUNT_MODULE_LABEL key=DISCOUNT_MODULE_NAME from=$DISCOUNT_MODULES}
                                        <tr>
                                            <td>
                                                <div class="form-check">
                                                    <input class="form-check-input discountModule" type="checkbox" id="discountModule{$DISCOUNT_MODULE_NAME}" value="{$DISCOUNT_MODULE_NAME}" {if in_array($DISCOUNT_MODULE_NAME, $DISCOUNT_ENABLED_MODULES)}checked{/if}>
                                                    <label class="form-check-label" for="discountModule{$DISCOUNT_MODULE_NAME}">{$DISCOUNT_MODULE_LABEL}</label>
                                                </div>
                                            </td>
                                            <td>
                                                {if !empty($DISCOUNT_STATUS_VALUES[$DISCOUNT_MODULE_NAME])}
                                                    <select class="inputElement discountLockedStates" multiple data-module="{$DISCOUNT_MODULE_NAME}" aria-label="{vtranslate('LBL_DISCOUNT_LOCKED_STATES', $QUALIFIED_MODULE)} – {$DISCOUNT_MODULE_LABEL}">
                                                        {foreach item=STATUS_LABEL key=STATUS_VALUE from=$DISCOUNT_STATUS_VALUES[$DISCOUNT_MODULE_NAME]}
                                                            <option value="{Vtiger_Util_Helper::toSafeHTML($STATUS_VALUE)}" {if in_array($STATUS_VALUE, $DISCOUNT_LOCKED_STATES[$DISCOUNT_MODULE_NAME]|default:[], true)}selected{/if}>{$STATUS_LABEL|escape:'html'}</option>
                                                        {/foreach}
                                                    </select>
                                                {else}
                                                    <span class="text-secondary">{vtranslate('LBL_DISCOUNT_NO_STATUS_FIELD', $QUALIFIED_MODULE)}</span>
                                                {/if}
                                            </td>
                                        </tr>
                                    {/foreach}
                                    </tbody>
                                </table>
                                <div class="form-text">{vtranslate('LBL_DISCOUNT_LOCKED_STATES_HELP', $QUALIFIED_MODULE)}</div>
                            </div>
                            <h5 class="pt-2">
                                {vtranslate('LBL_DISCOUNT_MATRIX', $QUALIFIED_MODULE)}
                                <small class="fw-normal text-secondary ms-2">{vtranslate('LBL_DISCOUNT_MATRIX_LEGEND', $QUALIFIED_MODULE)} {vtranslate('LBL_DISCOUNT_AUTO', $QUALIFIED_MODULE)} / <span class="text-danger-emphasis">{vtranslate('LBL_DISCOUNT_MAX', $QUALIFIED_MODULE)}</span></small>
                            </h5>
                            <div class="discountMatrixContainer">
                                {include file="DiscountMatrix.tpl"|vtemplate_path:$QUALIFIED_MODULE}
                            </div>
                            <div class="alert alert-info mt-3 mb-0">{vtranslate('LBL_DISCOUNT_HELP', $QUALIFIED_MODULE)}</div>
                        </div>
                        <div class="container-fluid py-3">
                            <div class="row">
                                <div class="col text-center"><button type="submit" class="btn btn-primary active saveButton">{vtranslate('LBL_SAVE', $MODULE)}</button></div>
                            </div>
                        </div>
                    </form>
                    <div class="container-fluid border-top pt-3 px-3 pb-3 discountExceptions" data-prefill-scope="{Vtiger_Util_Helper::toSafeHTML($DISCOUNT_EXCEPTION_PREFILL_SCOPE)}" data-prefill-account="{Vtiger_Util_Helper::toSafeHTML($DISCOUNT_EXCEPTION_PREFILL_ACCOUNT)}">
                        <div class="d-flex flex-wrap align-items-center gap-2 pb-2">
                            <h5 class="m-0 me-auto">{vtranslate('LBL_DISCOUNT_EXCEPTIONS', $QUALIFIED_MODULE)}</h5>
                            <label class="form-label m-0 text-secondary" for="discountExceptionFilter">{vtranslate('LBL_DISCOUNT_EXCEPTION_FILTER', $QUALIFIED_MODULE)}</label>
                            <select class="form-select form-select-sm w-auto discountExceptionFilter" id="discountExceptionFilter">
                                <option value="active" {if $DISCOUNT_EXCEPTION_FILTER eq 'active'}selected{/if}>{vtranslate('LBL_DISCOUNT_EXCEPTION_FILTER_ACTIVE', $QUALIFIED_MODULE)}</option>
                                <option value="all" {if $DISCOUNT_EXCEPTION_FILTER eq 'all'}selected{/if}>{vtranslate('LBL_DISCOUNT_EXCEPTION_FILTER_ALL', $QUALIFIED_MODULE)}</option>
                            </select>
                            <button type="button" class="btn btn-outline-secondary btn-sm addDiscountException"><i class="fa fa-plus"></i> {vtranslate('LBL_DISCOUNT_EXCEPTION_ADD', $QUALIFIED_MODULE)}</button>
                        </div>
                        <div class="discountExceptionsContainer">
                            {include file="DiscountExceptions.tpl"|vtemplate_path:$QUALIFIED_MODULE}
                        </div>
                        <div class="form-text">{vtranslate('LBL_DISCOUNT_EXCEPTIONS_HELP', $QUALIFIED_MODULE)}</div>
                    </div>
                </div>
                {if $ROLE_LIMITS_AVAILABLE}
                    <div class="tab-pane {if $ACTIVE_TAB eq 'roleLimits'}active{/if}" id="roleLimits">
                        <form name="roleLimitsForm" id="roleLimitsForm" method="POST">
                            <div class="detailViewInfo container-fluid pt-3 px-3">
                                <h5>{vtranslate('LBL_ROLE_LIMITS', $QUALIFIED_MODULE)}</h5>
                                <div class="roleLimitsContainer">
                                    {include file="RoleLimits.tpl"|vtemplate_path:$QUALIFIED_MODULE}
                                </div>
                                <div class="alert alert-info mt-3 mb-0">{vtranslate('LBL_ROLE_LIMITS_HELP', $QUALIFIED_MODULE)}</div>
                            </div>
                            <div class="container-fluid py-3">
                                <div class="row">
                                    <div class="col text-center"><button type="submit" class="btn btn-primary active saveButton">{vtranslate('LBL_SAVE', $MODULE)}</button></div>
                                </div>
                            </div>
                        </form>
                    </div>
                {/if}
            </div>
        </div>
    </div>
</div>