{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
{assign var=FIELD_INFO value=$FIELD_MODEL->getFieldInfo()}
{assign var=SPECIAL_VALIDATOR value=$FIELD_MODEL->getValidator()}
{assign var=PICKLIST_VALUES value=$FIELD_INFO['editablepicklistvalues']}
{assign var=PICKLIST_COLORS value=$FIELD_INFO['picklistColors']|default:[]}
{assign var=CURRENT_VALUE value=php7_trim(decode_html($FIELD_MODEL->get('fieldvalue')))}
{assign var=ALLOW_UNLISTED_VALUE value=$FIELD_MODEL->isUnlistedPicklistOptionAllowed()}
{assign var=HIDE_CURRENT_VALUE value=!$ALLOW_UNLISTED_VALUE && $CURRENT_VALUE neq '' && !isset($PICKLIST_VALUES[$CURRENT_VALUE])}
{assign var=PRESERVE_CURRENT_VALUE value=$HIDE_CURRENT_VALUE && !empty($RECORD_ID)}
<select data-fieldname="{$FIELD_MODEL->getFieldName()}"
		data-fieldtype="picklist"
		class="inputElement select2 form-select {if $OCCUPY_COMPLETE_WIDTH}row{/if}"
		type="picklist" name="{$FIELD_MODEL->getFieldName()}"
		{if !empty($SPECIAL_VALIDATOR)}
			data-validator='{Zend_Json::encode($SPECIAL_VALIDATOR)}'
		{/if}
		data-selected-value='{if !$HIDE_CURRENT_VALUE}{$FIELD_MODEL->get('fieldvalue')}{/if}'
		{if $FIELD_INFO["mandatory"] eq true && !$PRESERVE_CURRENT_VALUE}
			data-rule-required="true"
		{/if}
		{if php7_count($FIELD_INFO['validator'])}
			data-specific-rules='{ZEND_JSON::encode($FIELD_INFO["validator"])}'
		{/if}
		data-minimum-results-for-search="11"
>
	{if $PRESERVE_CURRENT_VALUE}
		{* A disabled option leaves the field out of the save request until a permitted value is chosen. *}
		<option value="" selected disabled>{vtranslate('LBL_SELECT_OPTION','Vtiger')}</option>
	{elseif $FIELD_MODEL->isEmptyPicklistOptionAllowed()}
		<option value=""{if $HIDE_CURRENT_VALUE} selected{/if}>{vtranslate('LBL_SELECT_OPTION','Vtiger')}</option>
	{/if}
	{assign var=CURRENT_VALUE_FOUND value=false}
	{assign var=DENIED_VALUES value=$FIELD_MODEL->get('record_action_denied_values')}
	{foreach item=PICKLIST_VALUE key=PICKLIST_NAME from=$PICKLIST_VALUES}
		<option value="{Vtiger_Util_Helper::toSafeHTML($PICKLIST_NAME)}" {if isset($PICKLIST_COLORS[$PICKLIST_NAME]) && $PICKLIST_COLORS[$PICKLIST_NAME]}data-picklist-color="{$PICKLIST_COLORS[$PICKLIST_NAME]|escape}"{/if} {if $CURRENT_VALUE eq php7_trim($PICKLIST_NAME)} selected {/if}{if !empty($DENIED_VALUES[$PICKLIST_NAME]) && $CURRENT_VALUE neq php7_trim($PICKLIST_NAME)} disabled title="{$DENIED_VALUES[$PICKLIST_NAME]|escape}"{/if}>{$PICKLIST_VALUE}</option>
		{if $CURRENT_VALUE eq php7_trim($PICKLIST_NAME)}
			{assign var=CURRENT_VALUE_FOUND value=true}
		{/if}
	{/foreach}
	{if $ALLOW_UNLISTED_VALUE && $CURRENT_VALUE_FOUND eq false && $CURRENT_VALUE neq ''}
		{assign var=ALL_PICKLIST_VALUES value=$FIELD_INFO['picklistvalues']}
		{if isset($ALL_PICKLIST_VALUES[$CURRENT_VALUE])}
		<option value="{$CURRENT_VALUE}" selected>{vtranslate($CURRENT_VALUE, $MODULE)}</option>
		{/if}
	{/if}
</select>
{/strip}
