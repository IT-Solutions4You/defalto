{**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 *}
{strip}
	<div class="listViewPageDiv px-4 pb-4" id="listViewContent">
		<div class="bg-body rounded">
			<div class="p-3 border-bottom">
				<h4 class="m-0">{vtranslate('CustomerPortal', $QUALIFIED_MODULE)}</h4>
			</div>
			<form id="customerPortalForm" name="customerPortalForm" action="index.php" method="POST" class="form-horizontal">
				<input type="hidden" name="portalModulesInfo" value="" />
				<div class="container-fluid pt-3 px-3">
					<div class="form-group row align-items-center">
						<label for="defaultAssignee" class="col-lg-3 control-label fieldLabel pb-3">
							<span>{vtranslate('LBL_DEFAULT_ASSIGNEE', $QUALIFIED_MODULE)}</span>
						</label>
						<div class="fieldValue col-lg-6 pb-3">
							<div class="input-group">
								<select name="defaultAssignee" class="select2 inputElement form-select">
									<optgroup label="{vtranslate('LBL_USERS', $QUALIFIED_MODULE)}" >
										{foreach item=USER_MODEL from=$USER_MODELS}
											{assign var=USER_ID value=$USER_MODEL->getId()}
											<option value="{$USER_ID}" {if $CURRENT_DEFAULT_ASSIGNEE eq $USER_ID} selected {/if}>{$USER_MODEL->getName()}</option>
										{/foreach}
									</optgroup>
									<optgroup label="{vtranslate('LBL_GROUPS', $QUALIFIED_MODULE)}">
										{foreach item=GROUP_MODEL from=$GROUP_MODELS}
											{assign var=GROUP_ID value=$GROUP_MODEL->getId()}
											<option value="{$GROUP_ID}" {if $CURRENT_DEFAULT_ASSIGNEE eq $GROUP_ID} selected {/if}>{$GROUP_MODEL->getName()}</option>
										{/foreach}
									</optgroup>
								</select>
								<div class="input-group-addon input-select-addon input-group-text" data-bs-toggle="tooltip" title="{vtranslate('LBL_DEFAULT_ASSIGNEE_MESSAGE', $QUALIFIED_MODULE)}">
									<i class="fa fa-info-circle"></i>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="container-fluid px-3">
					<div class="form-group row align-items-center">
						<label for="portalUser" class="col-lg-3 control-label fieldLabel pb-3">
							<span>{vtranslate('LBL_PORTAL_USER', $QUALIFIED_MODULE)}</span>
						</label>
						<div class="fieldValue col-lg-6 pb-3">
							<div class="input-group">
								<select id="portalUser" name="portalUser" class="select2 inputElement form-select">
									<option value="">{vtranslate('LBL_SELECT_OPTION', 'Core')}</option>
									{foreach key=USER_ID item=USER_NAME from=$PORTAL_USER_CANDIDATES}
										<option value="{$USER_ID}" {if $CURRENT_PORTAL_USER eq $USER_ID}selected{/if}>{$USER_NAME|escape}</option>
									{/foreach}
								</select>
								<button type="button" class="btn btn-outline-secondary" id="createPortalUser">{vtranslate('LBL_CREATE_PORTAL_USER', $QUALIFIED_MODULE)}</button>
								<div class="input-group-text" data-bs-toggle="tooltip" title="{vtranslate('LBL_PORTAL_USER_MESSAGE', $QUALIFIED_MODULE)}">
									<i class="fa fa-info-circle"></i>
								</div>
							</div>
							<div class="alert alert-warning mt-2 mb-0 portalUserMissing {if $CURRENT_PORTAL_USER}hide{/if}">{vtranslate('LBL_PORTAL_USER_NOT_SET', $QUALIFIED_MODULE)}</div>
							{if !empty($PORTAL_PRIVATE_SHARING_MODULES)}
								<div class="alert alert-warning mt-2 mb-0">{vtranslate('LBL_PORTAL_PRIVATE_SHARING', $QUALIFIED_MODULE, implode(', ', $PORTAL_PRIVATE_SHARING_MODULES))|escape}</div>
							{/if}
						</div>
					</div>
				</div>
				<div class="container-fluid px-3">
					<div class="form-group row align-items-center">
						<label for="portal-url" class="col-lg-3 control-label fieldLabel pb-3">
							<span>{vtranslate('LBL_PORTAL_URL', $QUALIFIED_MODULE)}</span>
						</label>
						<div class="col-lg-6 fieldValue pb-3">
							<div class="input-group">
								<input value="{$PORTAL_URL}" class="form-control" disabled="disabled">
								<a target="_blank" href="{$PORTAL_URL}" class="input-group-addon input-select-addon input-group-text">
									<i class="fa-solid fa-link"></i>
								</a>
								<div class="input-group-addon input-select-addon input-group-text" data-bs-toggle="tooltip" title="{vtranslate('LBL_PORTAL_URL_MESSAGE', $QUALIFIED_MODULE)}">
									<i class="fa fa-info-circle"></i>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="container-fluid px-3 mt-3">
					<h4 class="pb-3 border-bottom">{vtranslate('LBL_PORTAL_UPLOADS', $QUALIFIED_MODULE)}</h4>
					<div class="form-group row align-items-center">
						<label for="uploadMaxSize" class="col-lg-3 control-label fieldLabel pb-3">
							<span>{vtranslate('LBL_PORTAL_UPLOAD_MAX_SIZE', $QUALIFIED_MODULE)}</span>
						</label>
						<div class="fieldValue col-lg-6 pb-3">
							<div class="input-group">
								<input type="number" id="uploadMaxSize" name="uploadMaxSize" class="form-control" min="1" max="{$CRM_UPLOAD_MAX_SIZE}" step="1" value="{$UPLOAD_LIMITS['max_size_mb']}" data-rule-required="true" data-rule-positive="true">
								<span class="input-group-text">MB</span>
								<div class="input-group-addon input-select-addon input-group-text" data-bs-toggle="tooltip" title="{vtranslate('LBL_PORTAL_UPLOAD_MAX_SIZE_MESSAGE', $QUALIFIED_MODULE, $CRM_UPLOAD_MAX_SIZE)}">
									<i class="fa fa-info-circle"></i>
								</div>
							</div>
						</div>
					</div>
					<div class="form-group row align-items-center">
						<label for="uploadMaxFiles" class="col-lg-3 control-label fieldLabel pb-3">
							<span>{vtranslate('LBL_PORTAL_UPLOAD_MAX_FILES', $QUALIFIED_MODULE)}</span>
						</label>
						<div class="fieldValue col-lg-6 pb-3">
							<input type="number" id="uploadMaxFiles" name="uploadMaxFiles" class="form-control" min="1" max="{$UPLOAD_MAX_FILES_LIMIT}" step="1" value="{$UPLOAD_LIMITS['max_files']}" data-rule-required="true" data-rule-positive="true">
						</div>
					</div>
					<div class="form-group row align-items-center">
						<label for="uploadExtensions" class="col-lg-3 control-label fieldLabel pb-3">
							<span>{vtranslate('LBL_PORTAL_UPLOAD_EXTENSIONS', $QUALIFIED_MODULE)}</span>
						</label>
						<div class="fieldValue col-lg-6 pb-3">
							<div class="input-group">
								<input type="text" id="uploadExtensions" name="uploadExtensions" class="form-control" value="{$UPLOAD_EXTENSIONS}">
								<div class="input-group-addon input-select-addon input-group-text" data-bs-toggle="tooltip" title="{vtranslate('LBL_PORTAL_UPLOAD_EXTENSIONS_MESSAGE', $QUALIFIED_MODULE)}">
									<i class="fa fa-info-circle"></i>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="container-fluid mt-4">
					<div class="row">
						<div class="col-lg-3">
							<h4 class="pb-3 border-bottom">{vtranslate('LBL_LAYOUT_HEADER',$QUALIFIED_MODULE)}</h4>
							<ul class="nav nav-tab nav-stacked flex-column" id="portalModulesTable">
								<li class="nav-item portalModuleRow active unsortable cp-modules-home" data-id="" data-sequence="1" data-module="Dashboard">
									<a class="nav-link" href="javascript:void(0);">
										<strong class="portal-home-module">{vtranslate('LBL_HOME',$QUALIFIED_MODULE)}</strong>
									</a>
								</li>
								{foreach key=TAB_ID item=MODEL from=$MODULES_MODELS name=moduleModels}
									{assign var=MODULE_NAME value=$MODEL->get('name')}
									<li class="nav-item portalModuleRow bgColor cp-tabs" {if $smarty.foreach.moduleModels.last} style="border-color: #ddd; border-image: none; border-style: solid; border-width: 0 0 1px 1px;"{/if}
										data-id="{$TAB_ID}" data-sequence="{$MODEL->get('sequence')}"
										data-module="{$MODULE_NAME}">
										<input type="hidden" name="portalModulesInfo[{$TAB_ID}][sequence]" value="{$MODEL->get('sequence')}"/>
										<a href="javascript:void(0);" class="nav-link cp-modules py-3">
											<span class="checkbox">
												<img class="drag-portal-module me-2" src="layouts/d1/resources/Images/drag.png" border="0" title="Drag And Drop To Reorder Portal Menu In Customer Portal"/>
												<input class="enabledModules portal-module-name form-check-input" name="{$TAB_ID}" type="checkbox" value="{$MODEL->get('visible')}" {if $MODEL->get('visible')}checked{/if} />
												<span class="ms-2">{vtranslate($MODULE_NAME, $MODULE_NAME)}</span>
											</span>
										</a>
									</li>
								{/foreach}
							</ul>
						</div>
						<div class="col-lg portal-dashboard">
							<div id="dashboardContent" class="show container-fluid">
								<h4 class="pb-3 border-bottom">{vtranslate('LBL_HOME_LAYOUT',$QUALIFIED_MODULE)}</h4>
								<input type="hidden" name="defaultWidgets" value='{Vtiger_Functions::jsonEncode($WIDGETS,true)}'/>
								{include file='CustomerPortalDashboard.tpl'|@vtemplate_path:$QUALIFIED_MODULE}
							</div>
							{foreach key=TAB_ID item=MODEL from=$MODULES_MODELS}
								<div id="fieldContent_{$MODEL->get('name')}" class="hide">
									{$MODEL->get('name')}
								</div>
							{/foreach}
						</div>
						<div class="container-fluid py-3">
							<div class="row">
								<div class="col"></div>
								<div class="col">
									<button type="submit" class="btn btn-primary active saveButton" id="savePortalInfo" name="savePortalInfo" type="submit" disabled>{vtranslate('LBL_SAVE', $MODULE)}</button>
								</div>
							</div>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>
{/strip}
