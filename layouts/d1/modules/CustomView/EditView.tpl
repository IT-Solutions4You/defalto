{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
	<div id="filterContainer" class="h-100">
		<form id="CustomView" class="h-100">
			<div class="modal-content border-0" >
				{if $RECORD_ID}
					{assign var="TITLE" value={vtranslate('LBL_EDIT_CUSTOM',$MODULE)}}
				{else}
					{assign var="TITLE" value={vtranslate('LBL_CREATE_LIST',$MODULE)}}
				{/if}
				{include file="ModalHeader.tpl"|vtemplate_path:$MODULE TITLE=$TITLE}
				<div class="modal-body overflow-auto p-3">
					<div class="customview-content row">
						<input type=hidden name="record" id="record" value="{$RECORD_ID}" />
						<input type="hidden" name="module" value="{$MODULE}" />
						<input type="hidden" name="action" value="Save" />
						<input type="hidden" id="sourceModule" name="source_module" value="{$SOURCE_MODULE}"/>
						<input type="hidden" id="stdfilterlist" name="stdfilterlist" value=""/>
						<input type="hidden" id="advfilterlist" name="advfilterlist" value=""/>
						<input type="hidden" name="status" value="{$CV_PRIVATE_VALUE}"/>
						{if $RECORD_ID}
							<input type="hidden" name="status" value="{$CUSTOMVIEW_MODEL->get('status')}" />
						{/if}
						<input type="hidden" name="date_filters" data-value='{Vtiger_Util_Helper::toSafeHTML(ZEND_JSON::encode($DATE_FILTERS))}' />
						<div class="form-group p-2">
							<label class="py-2">
								<span>{vtranslate('LBL_VIEW_NAME',$MODULE)}</span>
								<span class="text-danger ms-2">*</span>
							</label>
							<div class="row">
								<div class="col-lg-6">
									<input class="form-control" type="text" data-record-id="{$RECORD_ID}" id="viewname" name="viewname" value="{$CUSTOMVIEW_MODEL->get('viewname')}" data-rule-required="true" data-rule-maxsize="100" data-rule-check-filter-duplicate='{Vtiger_Util_Helper::toSafeHTML(Zend_JSON::encode($CUSTOM_VIEWS_LIST))}'>
								</div>
								<div class="col-lg-6">
									<label class="checkbox-inline p-2">
										<input class="form-check-input" type="checkbox" name="setdefault" value="1" {if !$LIST_FILTER_DRAFT && $CUSTOMVIEW_MODEL->isDefault()} checked="checked"{/if}>
										<span class="ms-2">{vtranslate('LBL_SET_AS_DEFAULT',$MODULE)}</span>
									</label>
									<label class="checkbox-inline p-2">
										<input class="form-check-input" id="setmetrics" name="setmetrics" type="checkbox" value="1" {if !$LIST_FILTER_DRAFT && $CUSTOMVIEW_MODEL->get('setmetrics') eq '1'} checked="checked"{/if}>
										<span class="ms-2">{vtranslate('LBL_LIST_IN_METRICS',$MODULE)}</span>
									</label>
								</div>
							</div>
						</div>
						<div class="form-group p-2">
							<label class="py-2">
								{vtranslate('LBL_CHOOSE_COLUMNS',$MODULE)}
							</label>
							<div class="columnsSelectDiv clearfix">
                                <select name="selectColumns" data-rule-required="true" data-msg-required="{vtranslate('LBL_PLEASE_SELECT_ATLEAST_ONE_OPTION',$SOURCE_MODULE)}" data-placeholder="{vtranslate('LBL_ADD_MORE_COLUMNS',$MODULE)}" multiple class="select2 columnsSelect col-lg-10" id="viewColumnsSelect" data-dropdown-css-class="select2-hide-selected">
                                    {foreach key=BLOCK_LABEL item=COLUMNS from=$EDITOR_COLUMNS.groups}
                                        <optgroup label="{vtranslate($BLOCK_LABEL, $SOURCE_MODULE)|escape:'html'}">
                                            {foreach item=COLUMN from=$COLUMNS}
                                                <option value="{$COLUMN.value|escape:'html'}" data-field-name="{$COLUMN.name|escape:'html'}"{if $COLUMN.selected} selected="selected"{/if}>{Vtiger_Util_Helper::toSafeHTML(vtranslate($COLUMN.label, $SOURCE_MODULE))}{if $COLUMN.mandatory} *{/if}</option>
                                            {/foreach}
                                        </optgroup>
                                    {/foreach}
                                </select>
                                <input type="hidden" name="columnslist" value='{Vtiger_Functions::jsonEncode($EDITOR_COLUMNS.selected)}' />
                                <input id="mandatoryFieldsList" type="hidden" value='{Vtiger_Util_Helper::toSafeHTML(ZEND_JSON::encode($EDITOR_COLUMNS.mandatory))}' />
							</div>
							<div class="col-lg-2 col-md-2 col-sm-2"></div>
						</div>
						<div class="form-group p-2">
							<label class="filterHeaders py-2">{vtranslate('LBL_CHOOSE_FILTER_CONDITIONS', $MODULE)}:</label>
							<div class="filterElements well filterConditionContainer filterConditionsDiv">
								{include file='AdvanceFilter.tpl'|@vtemplate_path}
							</div>
						</div>
						<div class="form-group p-2">
							<label class="filterHeaders py-2">{vtranslate('LBL_FILTER_SORTING', $MODULE)}: </label>
							<div class="well">
								{include file='SortBy.tpl'|@vtemplate_path:$MODULE}
							</div>
						</div>
						<div class="form-group p-2">
							<label class="py-2">
								<input type="hidden" name="sharelist" value="0" />
								<input class="form-check-input" type="checkbox" data-toogle-members="true" name="sharelist" value="1" {if $LIST_SHARED} checked="checked"{/if}>
								<span class="ms-2">{vtranslate('LBL_SHARE_THIS_LIST',$MODULE)}</span>
							</label>
							<select id="memberList" class="col-lg-7 col-md-7 col-sm-7 select2 members op0{if $LIST_SHARED} fadeInx{/if}" multiple="true" name="members[]" data-placeholder="{vtranslate('LBL_ADD_USERS_ROLES', $MODULE)}" style="margin-bottom: 10px;" data-rule-required="{if $LIST_SHARED}true{else}false{/if}">
								<optgroup label="{vtranslate('LBL_ALL',$MODULE)}">
									<option value="All::Users" data-member-type="{vtranslate('LBL_ALL',$MODULE)}"
											{if ($CUSTOMVIEW_MODEL->get('status') == $CV_PUBLIC_VALUE)} selected="selected"{/if}>
										{vtranslate('LBL_ALL_USERS',$MODULE)}
									</option>
								</optgroup>
								{foreach from=$MEMBER_GROUPS key=GROUP_LABEL item=ALL_GROUP_MEMBERS}
									{assign var=TRANS_GROUP_LABEL value=$GROUP_LABEL}
									{if $GROUP_LABEL eq 'RoleAndSubordinates'}
										{assign var=TRANS_GROUP_LABEL value='LBL_ROLEANDSUBORDINATE'}
									{/if}
									{assign var=TRANS_GROUP_LABEL value={vtranslate($TRANS_GROUP_LABEL)}}
									<optgroup label="{$TRANS_GROUP_LABEL}">
										{foreach from=$ALL_GROUP_MEMBERS item=MEMBER}
											<option value="{$MEMBER->getId()}" data-member-type="{$GROUP_LABEL}" {if isset($SELECTED_MEMBERS_GROUP[$GROUP_LABEL][$MEMBER->getId()])}selected="true"{/if}>{$MEMBER->getName()}</option>
										{/foreach}
									</optgroup>
								{/foreach}
							</select>
							<input type="hidden" name="status" id="allUsersStatusValue" value="" data-public="{$CV_PUBLIC_VALUE}" data-private="{$CV_PRIVATE_VALUE}"/>
						</div>
					</div>
				</div>
				<div class="modal-footer modal-overlay-footer">
					<div class="container-fluid p-0">
						<div class="row">
							<div class="col-6">
								<a class="btn btn-primary cancelLink" href="javascript:void(0);" type="reset" data-bs-dismiss="modal">{vtranslate('LBL_CANCEL', $MODULE)}</a>
							</div>
							<div class="col-6 text-end">
								<button type='submit' class='btn btn-primary active saveButton' id="customViewSubmit">{vtranslate('LBL_SAVE', $MODULE)}</button>
							</div>
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>
{/strip}
