{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
{assign var="SPECIAL_VALIDATOR" value=$FIELD_MODEL->getValidator()}
{assign var="FIELD_INFO" value=$FIELD_MODEL->getFieldInfo()}
{if $FIELD_MODEL->get('uitype') eq '53'}
	{assign var=ALL_ACTIVEUSER_LIST value=$FIELD_INFO['picklistvalues'][vtranslate('LBL_USERS')]}
	{assign var=ALL_ACTIVEGROUP_LIST value=$FIELD_INFO['picklistvalues'][vtranslate('LBL_GROUPS')]}
	{assign var=ASSIGNED_USER_ID value=$FIELD_MODEL->get('name')}
        {assign var=CURRENT_USER_ID value=$USER_MODEL->get('id')}
	{assign var=FIELD_VALUE value=$FIELD_MODEL->get('fieldvalue')}

	{assign var=ACCESSIBLE_USER_LIST value=$USER_MODEL->getAccessibleUsersForModule($MODULE)}
	{assign var=ACCESSIBLE_GROUP_LIST value=$USER_MODEL->getAccessibleGroupForModule($MODULE)}

	{if $FIELD_VALUE eq ''}
		{assign var=FIELD_VALUE value=$CURRENT_USER_ID}
	{/if}
	<div class="Vtiger_Owner_UIType js-assignee-group-field{if $REQUEST_INSTANCE->get('view') eq 'Edit'} input-group flex-nowrap{/if}">
		<select class="inputElement form-control select2" type="owner" data-fieldtype="owner" data-fieldname="{$ASSIGNED_USER_ID}" data-name="{$ASSIGNED_USER_ID}" name="{$ASSIGNED_USER_ID}"
				{if $FIELD_INFO["mandatory"] eq true} data-rule-required="true" {/if}
				{if $REQUEST_INSTANCE->get('view') eq 'Edit'} data-width="50%" {/if}
				{if php7_count($FIELD_INFO['validator'])}
					data-specific-rules='{ZEND_JSON::encode($FIELD_INFO["validator"])}'
				{/if}
				>
			{if $FIELD_MODEL->isCustomField() || $VIEW_SOURCE eq 'MASSEDIT'} <option value="">{vtranslate('LBL_SELECT_OPTION','Vtiger')}</option> {/if}
			<optgroup label="{vtranslate('LBL_USERS')}">
				{foreach key=OWNER_ID item=OWNER_NAME from=$ALL_ACTIVEUSER_LIST}
						<option value="{$OWNER_ID}" data-picklistvalue= '{Core_Utils_Helper::getDecodedSafeHtml($OWNER_NAME)}' {if $FIELD_VALUE eq $OWNER_ID && $VIEW_SOURCE neq 'MASSEDIT'} selected {/if}
							{if array_key_exists($OWNER_ID, $ACCESSIBLE_USER_LIST)} data-recordaccess=true {else} data-recordaccess=false {/if}
							data-userId="{$CURRENT_USER_ID}">
						{Core_Utils_Helper::getDecodedSafeHtml($OWNER_NAME)}
						</option>
				{/foreach}
			</optgroup>
			<optgroup label="{vtranslate('LBL_GROUPS')}">
				{foreach key=OWNER_ID item=OWNER_NAME from=$ALL_ACTIVEGROUP_LIST}
					<option value="{$OWNER_ID}" data-picklistvalue= '{Core_Utils_Helper::getDecodedSafeHtml($OWNER_NAME)}' {if $FIELD_MODEL->get('fieldvalue') eq $OWNER_ID} selected {/if}
						{if array_key_exists($OWNER_ID, $ACCESSIBLE_GROUP_LIST)} data-recordaccess=true {else} data-recordaccess=false {/if} >
						    {Core_Utils_Helper::getDecodedSafeHtml(vtranslate($OWNER_NAME, $MODULE))}
					</option>
				{/foreach}
			</optgroup>
		</select>
		{if $REQUEST_INSTANCE->get('view') eq 'Edit'}
			<button type="button" class="input-group-addon input-group-text cursorPointer js-create-assignee-group" data-field="{$ASSIGNED_USER_ID|escape}" title="{vtranslate('LBL_ADD_GROUP', 'Core')|escape}" aria-label="{vtranslate('LBL_ADD_GROUP', 'Core')|escape}"><i class="fa fa-plus"></i></button>
		{/if}
	</div>
{/if}
{* TODO - UI type 52 needs to be handled *}
{/strip}
