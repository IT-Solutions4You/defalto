{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}

<div id="overlayPageContent" class="contentsDiv col-sm-12">
    <form id="InventoryItemPopupForm">
        <input type="hidden" name="module" value="{$MODULE}" />
        <input type="hidden" name="record" value="{$RECORD}" />
        <input type="hidden" name="source_module" value="{$SOURCE_MODULE}" />
        <input type="hidden" name="source_record" value="{$SOURCE_RECORD}" />
        <input type="hidden" name="item_type" value="{$ITEM_TYPE}" />
        <input type="hidden" name="sequence" value="{if isset($DATA.sequence)}{$DATA.sequence}{/if}" />
        <input type="hidden" name="insert_after_sequence" value="{if isset($INSERT_AFTER_SEQUENCE)}{$INSERT_AFTER_SEQUENCE}{/if}" />

        {if $HARD_FORMATTED_RECORD_STRUCTURE.productid neq ''}
            {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE['productid'][1]}
            {assign var=FIELD_NAME value=$FIELD->get('name')}
            <div class="d-flex flex-row py-2">
                <div class="col-lg-12">
                    <div class="input-group">
                        <input type="text" id="item_text" name="item_text" value="{if isset($DATA.item_text)}{$DATA.item_text}{/if}"
                               class="item_text form-control autoComplete" placeholder="{vtranslate('LBL_TYPE_SEARCH', $MODULE)} {vtranslate($ITEM_TYPE, $ITEM_TYPE)}"
                               data-rule-required=true />
                        <input type="hidden" id="productid" name="productid" value="{if isset($DATA.productid)}{$DATA.productid}{/if}" class="productid" />
                        <span class="input-group-text lineItemPopup cursorPointer" data-popup="{$ITEM_TYPE}Popup" title="{vtranslate($ITEM_TYPE,$MODULE)}"
                              data-module-name="{$ITEM_TYPE}" style="display: none;">{Vtiger_Module_Model::getModuleIconPath($ITEM_TYPE)}</span>
                        <input type="hidden" id="lineItemType" name="lineItemType" value="{$ITEM_TYPE}" class="lineItemType" />
                        <span class="input-group-addon input-group-text cursorPointer clearLineItem" title="{vtranslate('LBL_CLEAR',$MODULE)}"><i class="fa fa-xmark"></i></span>
                        <span class="input-group-addon input-group-text cursorPointer createLineItem" title="{vtranslate('LBL_ADD',$MODULE)}"><i class="fa fa-plus"></i></span>
                    </div>
                </div>
            </div>
        {/if}

        {if $HARD_FORMATTED_RECORD_STRUCTURE.description neq ''}
            {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE['description'][1]}
            {assign var=FIELD_NAME value=$FIELD->get('name')}
            <div class="d-flex flex-row py-2">
                <div class="col-lg-12 py-2">
                    <textarea id="description" name="description" class="description form-control">{if isset($DATA.description)}{$DATA.description}{/if}</textarea>
                </div>
            </div>
        {/if}

        {if $FORMATTED_RECORD_STRUCTURE neq ''}
            {foreach from=$FORMATTED_RECORD_STRUCTURE item=FIELD_DATA key=FIELD_NAME name=formatted_structure_loop}
                {if $smarty.foreach.formatted_structure_loop.iteration % 2 == 1}
                    <div class="d-flex flex-row py-2">
                {/if}
                {if isset($DATA[$FIELD_NAME])}
                    {assign var=FIELD_VALUE value=$DATA[$FIELD_NAME]}
                {else}
                    {assign var=FIELD_VALUE value=''}
                {/if}
                <div class="col-lg-2">
                    <div class="py-2 h-100 paddingLeft5px">
                        <div class="fieldlabel text-truncate medium">
                            {$FIELD_DATA.0}
                        </div>
                    </div>
                </div>
                {assign var=FIELD value=$FIELD_DATA.1}
                <div class="col-lg-3">
                    {if $FIELD->getFieldDataType() eq 'integer' or $FIELD->getFieldDataType() eq 'double' or $FIELD->getFieldDataType() eq 'currency' or $FIELD->getFieldDataType() eq 'percentage'}
                        <input id="{$FIELD_NAME}" name="{$FIELD_NAME}" type="text"
                               class="{$FIELD_NAME} inputElement form-control replaceCommaWithDot allowOnlyNumbers textAlignRight" value="{$FIELD_VALUE}"/>
                    {else}
                        {assign var="FIELD_MODEL" value=$FIELD}
                        {assign var="dummy" value=$FIELD_MODEL->set('fieldvalue', $FIELD_VALUE)}
                        {include file=vtemplate_path($FIELD_MODEL->getUITypeModel()->getTemplateName(),$MODULE_NAME) FIELD_MODEL=$FIELD_MODEL USER_MODEL=$USER_MODEL MODULE=$MODULE_NAME RECORD=$RECORD}
                    {/if}
                </div>
                {if $smarty.foreach.formatted_structure_loop.iteration % 2 == 0 or $smarty.foreach.formatted_structure_loop.last}
                    </div>
                {/if}
            {/foreach}
        {/if}

        <div class="d-flex flex-row py-2">
            {if $HARD_FORMATTED_RECORD_STRUCTURE.quantity neq ''}
                <div class="col-lg-2">
                    <div class="py-2 h-100 paddingLeft5px">
                        <div class="fieldlabel text-truncate medium">
                            {$HARD_FORMATTED_RECORD_STRUCTURE['quantity'][0]}
                        </div>
                    </div>
                </div>
                {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE['quantity'][1]}
                {assign var=FIELD_NAME value=$FIELD->get('name')}
                <div class="col-lg-3">
                    <input id="{$FIELD_NAME}" name="{$FIELD_NAME}" type="text"
                           class="{$FIELD_NAME} inputElement form-control replaceCommaWithDot allowOnlyNumbers textAlignRight" value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"/>
                </div>
            {/if}
            {if $HARD_FORMATTED_RECORD_STRUCTURE.price neq ''}
                <div class="col-lg-2">
                    <div class="py-2 h-100 paddingLeft5px">
                        <div class="fieldlabel text-truncate medium">
                            {$HARD_FORMATTED_RECORD_STRUCTURE['price'][0]}
                        </div>
                    </div>
                </div>
                {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE['price'][1]}
                {assign var=FIELD_NAME value=$FIELD->get('name')}
                <div class="col-lg-3 pe-2 pe-md-0">
                    <div class="input-group">
                        <input id="{$FIELD_NAME}" name="{$FIELD_NAME}" type="text"
                               class="{$FIELD_NAME} inputElement form-control replaceCommaWithDot allowOnlyNumbers textAlignRight"
                               value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"{if $PRICE_READONLY} data-price-readonly="1"{/if}{if $PRICE_LOCKED} readonly="readonly"{/if}/>
                        {if !$PRICE_READONLY}
                        <span class="input-group-addon input-group-text cursorPointer choosePriceBook" title="{vtranslate('LBL_EDIT',$MODULE)}">
                                                {Vtiger_Module_Model::getModuleIconPath('PriceBooks')}
                                            </span>
                        {/if}
                    </div>
                    <input id="pricebookid" name="pricebookid" class="pricebookid" type="hidden" value="{if isset($DATA.pricebookid)}{$DATA.pricebookid}{/if}"/>
                </div>
            {/if}
            {if $HARD_FORMATTED_RECORD_STRUCTURE.subtotal neq ''}
                {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE['subtotal'][1]}
                {assign var=FIELD_NAME value=$FIELD->get('name')}
                <div class="col-lg-2">
                    <div class="py-2 h-100">
                        <div class="display_subtotal textAlignRight">{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}</div>
                    </div>
                </div>
                <input id="{$FIELD_NAME}" name="{$FIELD_NAME}" type="hidden" class="{$FIELD_NAME} inputElement form-control" value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"/>
            {/if}
        </div>

        <div class="d-flex flex-row py-2">
            {if $HARD_FORMATTED_RECORD_STRUCTURE.unit neq ''}
                <div class="col-lg-2">
                    <div class="py-2 h-100 paddingLeft5px">
                        <div class="fieldlabel text-truncate medium">
                            {$HARD_FORMATTED_RECORD_STRUCTURE['unit'][0]}
                        </div>
                    </div>
                </div>
                {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE['unit'][1]}
                {assign var=FIELD_NAME value=$FIELD->get('name')}
                <div class="col-lg-3">
                    <input id="{$FIELD_NAME}" name="{$FIELD_NAME}" type="text" class="{$FIELD_NAME} inputElement form-control" value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"/>
                </div>
            {else}
                <div class="col-lg-5">
                </div>
            {/if}
            {if $HARD_FORMATTED_RECORD_STRUCTURE.purchase_cost neq ''}
                {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.purchase_cost.1}
                {assign var=FIELD_NAME value=$FIELD->get('name')}
                <div class="col-lg-2">
                    <div class="py-2 h-100 paddingLeft5px">
                        <div class="fieldlabel text-truncate medium">
                            {$HARD_FORMATTED_RECORD_STRUCTURE.purchase_cost.0}
                        </div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="input-group">
                        <input type="text" id="{$FIELD_NAME}" name="{$FIELD_NAME}" value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"
                               class="{$FIELD_NAME} inputElement form-control textAlignRight allowOnlyNumbers replaceCommaWithDot"/>
                        <span class="input-group-addon input-group-text">{$CURRENCY_SYMBOL}</span>
                    </div>
                    <div class="display_{$FIELD_NAME} textAlignRight hide">{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}</div>
                </div>
            {else}
                <div class="col-lg-5">
                </div>
            {/if}
            <div class="col-lg-2 textAlignRight"></div>
        </div>

        {if !$DISCOUNT_VIEWABLE || $HARD_FORMATTED_RECORD_STRUCTURE.discount eq ''}
            {* Discount is hidden for the profile: the values stay in the form, so the item is calculated with them *}
            <input type="hidden" id="discount_type" name="discount_type" class="discount_type" value="{if isset($DATA.discount_type)}{$DATA.discount_type}{/if}"/>
            {* The popup calculation takes the amount of a direct discount from the discount input *}
            <input type="hidden" id="discount" name="discount" class="discount" value="{if isset($DATA.discount_type) && ($DATA.discount_type eq 'Direct' || $DATA.discount_type eq 'Amount') && isset($DATA.discount_amount)}{$DATA.discount_amount}{elseif isset($DATA.discount)}{$DATA.discount}{/if}"/>
            <input type="hidden" id="discount_amount" name="discount_amount" class="discount_amount" value="{if isset($DATA.discount_amount)}{$DATA.discount_amount}{/if}"/>
            <input type="hidden" id="price_after_discount" name="price_after_discount" class="price_after_discount" value="{if isset($DATA.price_after_discount)}{$DATA.price_after_discount}{/if}"/>
        {/if}
        {if $DISCOUNT_VIEWABLE && $HARD_FORMATTED_RECORD_STRUCTURE.discount neq ''}
            <div class="full_row">
                <div class="d-flex flex-row py-2">
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.discount.1}
                    {assign var=FIELD_NAME value=$FIELD->get('name')}
                    {assign var=DISCOUNT_VALUE value=''}
                    {if isset($DATA.discount_type) && ($DATA.discount_type eq 'Direct' || $DATA.discount_type eq 'Amount') && isset($DATA.discount_amount)}
                        {assign var=DISCOUNT_VALUE value=$DATA.discount_amount}
                    {elseif isset($DATA[$FIELD_NAME])}
                        {assign var=DISCOUNT_VALUE value=$DATA[$FIELD_NAME]}
                    {/if}
                    <div class="col-lg-2">
                        <div class="py-2 h-100 paddingLeft5px">
                            <div class="fieldlabel text-truncate medium">
                                {$HARD_FORMATTED_RECORD_STRUCTURE.discount.0}
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3">
                        <select name="discount_type" id="discount_type" class="inputElement select2 form-select discount_type" {if !$DISCOUNT_EDITABLE}disabled="disabled"{/if}>
                            <option value="">{vtranslate('--None--', 'InventoryItem')}</option>
                            <option value="Percentage"
                                    {if isset($DATA.discount_type) && ($DATA.discount_type eq 'Percentage' || $DATA.discount_type eq 'Percent')}selected{/if}>{vtranslate('Percentage', 'InventoryItem')}</option>
                            <option value="Direct"
                                    {if isset($DATA.discount_type) && ($DATA.discount_type eq 'Direct' || $DATA.discount_type eq 'Amount')}selected{/if}>{vtranslate('Direct', 'InventoryItem')}</option>
                            <option value="Discount per Unit"
                                    {if isset($DATA.discount_type) && $DATA.discount_type eq 'Discount per Unit'}selected{/if}>{vtranslate('Discount per Unit', 'InventoryItem')}</option>
                        </select>
                    </div>
                    <div class="col-lg-2">
                    </div>
                    <div class="col-lg-3 pe-2 pe-md-0">
                        <div class="input-group">
                            <input type="text" id="{$FIELD_NAME}" name="{$FIELD_NAME}" value="{$DISCOUNT_VALUE}"
                                   class="{$FIELD_NAME} inputElement form-control textAlignRight allowOnlyNumbers replaceCommaWithDot" {if !$DISCOUNT_EDITABLE}readonly="readonly"{/if}/>
                            <span class="input-group-addon input-group-text discountSymbol">{if isset($DATA.discount_type) && ($DATA.discount_type eq 'Percentage' || $DATA.discount_type eq 'Percent')}%{else}{$CURRENCY_SYMBOL}{/if}</span>
                        </div>
                        {* Automatic discount of the item (discount or exception of the organization): the script writes the text and the colour of the badge and asks again when the quantity changes (data-refresh) *}
                        <div class="autoDiscountInfo mt-1{if $AUTO_DISCOUNT eq ''} d-none{/if}" data-auto-discount="{$AUTO_DISCOUNT}" data-refresh="{if !empty($AUTO_DISCOUNT_REFRESH)}1{else}0{/if}">
                            <span class="badge rounded-pill fw-semibold autoDiscountBadge" title="{$AUTO_DISCOUNT_LABEL|escape}"></span>
                        </div>
                        <input type="hidden" name="currency_symbol" id="currency_symbol" value="{$CURRENCY_SYMBOL}"/>
                    </div>
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.discount_amount.1}
                    <div class="col-lg-2">
                        <div class="py-2 h-100">
                            <div class="display_{$FIELD->get('name')} textAlignRight">{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}</div>
                        </div>
                    </div>
                    <input id="{$FIELD->get('name')}" name="{$FIELD->get('name')}" type="hidden" class="{$FIELD->get('name')} inputElement form-control"
                           value="{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}"/>
                </div>
            </div>
        {/if}

        {if $DISCOUNT_VIEWABLE && $HARD_FORMATTED_RECORD_STRUCTURE.price_after_discount neq ''}
            {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.price_after_discount.1}
            <div class="d-flex flex-row py-2">
                <div class="col-lg-10 textAlignRight pe-2 pe-md-0">
                    <div class="fieldlabel text-truncate medium">
                        {$HARD_FORMATTED_RECORD_STRUCTURE.price_after_discount.0}
                    </div>
                </div>
                <div class="col-lg-2">
                    <div class="display_{$FIELD->get('name')} textAlignRight">{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}</div>
                </div>
                <input id="{$FIELD->get('name')}" name="{$FIELD->get('name')}" type="hidden" class="{$FIELD->get('name')} inputElement form-control"
                       value="{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}"/>
            </div>
        {/if}

        {if !$OVERALL_DISCOUNT_VIEWABLE || $HARD_FORMATTED_RECORD_STRUCTURE.overall_discount eq ''}
            <input type="hidden" id="overall_discount" name="overall_discount" class="overall_discount" value="{if isset($DATA.overall_discount)}{$DATA.overall_discount}{/if}" readonly="readonly"/>
            <input type="hidden" id="overall_discount_amount" name="overall_discount_amount" class="overall_discount_amount" value="{if isset($DATA.overall_discount_amount)}{$DATA.overall_discount_amount}{/if}"/>
            <input type="hidden" id="price_after_overall_discount" name="price_after_overall_discount" class="price_after_overall_discount" value="{if isset($DATA.price_after_overall_discount)}{$DATA.price_after_overall_discount}{/if}"/>
        {/if}
        {if $OVERALL_DISCOUNT_VIEWABLE && $HARD_FORMATTED_RECORD_STRUCTURE.overall_discount neq ''}
            <div class="full_row">
                <div class="d-flex flex-row py-2">
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.overall_discount.1}
                    {assign var=FIELD_NAME value=$FIELD->get('name')}
                    <div class="col-lg-10 textAlignRight pe-2 pe-md-0">
                        <div class="fieldlabel text-truncate medium">
                            {$HARD_FORMATTED_RECORD_STRUCTURE.overall_discount.0} (<span class="display_overall_discount">{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}</span> %)
                        </div>
                        <input type="hidden" id="{$FIELD_NAME}" name="{$FIELD_NAME}" value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"
                               class="{$FIELD_NAME} inputElement form-control textAlignRight allowOnlyNumbers replaceCommaWithDot" readonly="readonly"/>
                    </div>
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.overall_discount_amount.1}
                    <div class="col-lg-2">
                        <div class="display_{$FIELD->get('name')} textAlignRight">{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}</div>
                    </div>
                    <input id="{$FIELD->get('name')}" name="{$FIELD->get('name')}" type="hidden" class="{$FIELD->get('name')} inputElement form-control"
                           value="{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}"/>
                </div>
                {if $HARD_FORMATTED_RECORD_STRUCTURE.price_after_overall_discount neq ''}
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.price_after_overall_discount.1}
                    <div class="d-flex flex-row py-2">
                        <div class="col-lg-10 textAlignRight pe-2 pe-md-0">
                            <div class="fieldlabel text-truncate medium">
                                {$HARD_FORMATTED_RECORD_STRUCTURE.price_after_overall_discount.0}
                            </div>
                        </div>
                        <div class="col-lg-2">
                            <div class="display_{$FIELD->get('name')} textAlignRight">{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}</div>
                        </div>
                        <input id="{$FIELD->get('name')}" name="{$FIELD->get('name')}" type="hidden" class="{$FIELD->get('name')} inputElement form-control"
                               value="{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}"/>
                    </div>
                {/if}
            </div>
        {/if}


        {if $HARD_FORMATTED_RECORD_STRUCTURE.tax neq ''}
            <div class="full_row">
                <div class="d-flex flex-row py-2">
                    <div class="col-lg-5"></div>
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.tax.1}
                    {assign var=FIELD_NAME value=$FIELD->get('name')}
                    <div class="col-lg-2">
                        <div class="py-2 h-100 paddingLeft5px">
                            <div class="fieldlabel text-truncate medium">
                                {*$HARD_FORMATTED_RECORD_STRUCTURE.tax.0*}
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 pe-2 pe-md-0">
                        <div id="tax_div">
                            <select name="{$FIELD_NAME}" id="{$FIELD_NAME}" class="inputElement select2 form-select {$FIELD_NAME}">
                                <option value="0" data-taxid="0">{vtranslate('No Tax', 'InventoryItem')}</option>
                                {if isset($DATA['taxes'])}
                                {foreach item=taxDetails from=$DATA['taxes']}
                                    <option value="{$taxDetails.percentage}" data-taxid="{$taxDetails.taxid}"
                                            {if isset($taxDetails.selected) && $DATA.tax eq $taxDetails.selected}selected{/if}>{$taxDetails.tax_label} ({$taxDetails.percentage}%)
                                    </option>
                                {/foreach}
                                {/if}
                            </select>
                        </div>
                    </div>
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.tax_amount.1}
                    <div class="col-lg-2">
                        <div class="py-2 h-100">
                            <div class="display_{$FIELD->get('name')} textAlignRight">{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}</div>
                        </div>
                    </div>
                    <input id="{$FIELD->get('name')}" name="{$FIELD->get('name')}" type="hidden" class="{$FIELD->get('name')} inputElement form-control"
                           value="{if isset($DATA[$FIELD->get('name')])}{$DATA[$FIELD->get('name')]}{/if}"/>
                </div>
            </div>
        {/if}

        {if $HARD_FORMATTED_RECORD_STRUCTURE.price_total neq ''}
            <div class="full_row">
                <div class="d-flex flex-row py-2">
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.price_total.1}
                    {assign var=FIELD_NAME value=$FIELD->get('name')}
                    <div class="col-lg-10 textAlignRight pe-2 pe-md-0">
                        <div class="fieldlabel text-truncate medium font-bold">
                            {vtranslate('Item Total', 'InventoryItem')}
                        </div>
                    </div>
                    <div class="col-lg-2">
                        <div class="display_{$FIELD_NAME} textAlignRight font-bold">{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}</div>
                        <input id="{$FIELD_NAME}" name="{$FIELD_NAME}" type="hidden" class="{$FIELD_NAME} inputElement form-control"
                               value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"/>
                    </div>
                </div>
            </div>
        {/if}

        {if $HARD_FORMATTED_RECORD_STRUCTURE.margin neq ''}
            <div class="full_row">
                <div class="d-flex flex-row py-2">
                    {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.margin.1}
                    {assign var=FIELD_NAME value=$FIELD->get('name')}
                    <div class="col-lg-10 textAlignRight pe-2 pe-md-0">
                        <div class="fieldlabel text-truncate medium">
                            {vtranslate('LBL_MARGIN', 'InventoryItem')} (<span class="display_{$FIELD_NAME}">{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}</span> %)
                        </div>
                        <input id="{$FIELD_NAME}" name="{$FIELD_NAME}" type="hidden" class="{$FIELD_NAME} inputElement form-control"
                               value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"/>
                    </div>
                    {if $HARD_FORMATTED_RECORD_STRUCTURE.margin_amount neq ''}
                        {assign var=FIELD value=$HARD_FORMATTED_RECORD_STRUCTURE.margin_amount.1}
                        {assign var=FIELD_NAME value=$FIELD->get('name')}
                        <div class="col-lg-2">
                            <div class="display_{$FIELD_NAME} textAlignRight">{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}</div>
                            <input id="{$FIELD_NAME}" name="{$FIELD_NAME}" type="hidden" class="{$FIELD_NAME} inputElement form-control"
                                   value="{if isset($DATA[$FIELD_NAME])}{$DATA[$FIELD_NAME]}{/if}"/>
                        </div>
                    {/if}
                </div>
            </div>
        {/if}
    </form>
</div>
