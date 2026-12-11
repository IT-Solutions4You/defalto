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
			<div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
				<h4 class="m-0">{vtranslate('CustomerPortal', $QUALIFIED_MODULE)}</h4>
				{if $PORTAL_URL}
					<a class="btn btn-sm btn-outline-secondary" href="{$PORTAL_URL}" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square me-2"></i>{vtranslate('LBL_PORTAL_OPEN', $QUALIFIED_MODULE)}</a>
				{/if}
			</div>
			<form id="customerPortalForm" name="customerPortalForm" action="index.php" method="POST" class="form-horizontal">
				<input type="hidden" name="portalModulesInfo" value="" />
				<ul class="nav nav-tabs px-3 pt-3 js-portal-settings-tabs" role="tablist">
					<li class="nav-item" role="presentation"><button class="nav-link active" id="portalTabGeneralTab" data-bs-toggle="tab" data-bs-target="#portalTabGeneral" type="button" role="tab" aria-controls="portalTabGeneral" aria-selected="true"><i class="fa fa-sliders me-2"></i>{vtranslate('LBL_PORTAL_TAB_GENERAL', $QUALIFIED_MODULE)}{if $PORTAL_SETTINGS_WARNING}<i class="fa fa-triangle-exclamation text-warning ms-2" title="{vtranslate('LBL_PORTAL_TAB_WARNING', $QUALIFIED_MODULE)|escape}"></i>{/if}</button></li>
					<li class="nav-item" role="presentation"><button class="nav-link" id="portalTabModulesTab" data-bs-toggle="tab" data-bs-target="#portalTabModules" type="button" role="tab" aria-controls="portalTabModules" aria-selected="false"><i class="fa fa-bars me-2"></i>{vtranslate('LBL_PORTAL_TAB_MODULES', $QUALIFIED_MODULE)}</button></li>
					<li class="nav-item" role="presentation"><button class="nav-link" id="portalTabPaymentsTab" data-bs-toggle="tab" data-bs-target="#portalTabPayments" type="button" role="tab" aria-controls="portalTabPayments" aria-selected="false"><i class="fa fa-credit-card me-2"></i>{vtranslate('LBL_PORTAL_TAB_PAYMENTS', $QUALIFIED_MODULE)}</button></li>
					<li class="nav-item" role="presentation"><button class="nav-link" id="portalTabFilesTab" data-bs-toggle="tab" data-bs-target="#portalTabFiles" type="button" role="tab" aria-controls="portalTabFiles" aria-selected="false"><i class="fa fa-paperclip me-2"></i>{vtranslate('LBL_PORTAL_TAB_FILES', $QUALIFIED_MODULE)}</button></li>
				</ul>
				<div class="tab-content">
					<div class="tab-pane fade show active pt-3" id="portalTabGeneral" role="tabpanel" aria-labelledby="portalTabGeneralTab">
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
						<div class="container-fluid px-3">
							<div class="form-group row align-items-center">
								<label for="showHistory" class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_SHOW_HISTORY', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<div class="d-flex align-items-center gap-2">
										<div class="form-check form-switch mb-0">
											<input class="form-check-input" type="checkbox" role="switch" id="showHistory" name="showHistory" value="1"{if $PORTAL_SHOW_HISTORY} checked{/if}>
										</div>
										<i class="fa fa-info-circle" data-bs-toggle="tooltip" title="{vtranslate('LBL_PORTAL_SHOW_HISTORY_MESSAGE', $QUALIFIED_MODULE)|escape}"></i>
									</div>
								</div>
							</div>
						</div>
						{if !empty($PORTAL_LOGIN_COLLISIONS)}
							<div class="container-fluid px-3">
								<div class="alert alert-warning">
									<div>{vtranslate('LBL_PORTAL_LOGIN_COLLISIONS', $QUALIFIED_MODULE)}</div>
									<ul class="mb-0 mt-2">
										{foreach $PORTAL_LOGIN_COLLISIONS as $COLLISION}
											<li>
												<span class="fw-semibold">{$COLLISION.email|escape}</span>:
												{foreach $COLLISION.contacts as $CONTACT}
													<a class="ms-1" href="{$CONTACT.url}" target="_blank">{$CONTACT.label|escape}</a>{if !$CONTACT@last},{/if}
												{/foreach}
											</li>
										{/foreach}
									</ul>
								</div>
							</div>
						{/if}
					</div>
					<div class="tab-pane fade" id="portalTabModules" role="tabpanel" aria-labelledby="portalTabModulesTab">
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
									{if $PORTAL_AVAILABLE_MODULES}
										<div class="mt-3 js-portal-add-module">
											<label for="portalAddModule" class="form-label">{vtranslate('LBL_PORTAL_ADD_MODULE', $QUALIFIED_MODULE)}</label>
											<div class="input-group input-group-sm">
												<select class="form-select js-portal-add-module-name" id="portalAddModule">
													{foreach $PORTAL_AVAILABLE_MODULES as $AVAILABLE_MODULE_NAME => $AVAILABLE_MODULE_LABEL}
														<option value="{$AVAILABLE_MODULE_NAME}">{$AVAILABLE_MODULE_LABEL|escape}</option>
													{/foreach}
												</select>
												<button type="button" class="btn btn-outline-secondary js-portal-add-module-button"><i class="fa fa-plus me-1"></i>{vtranslate('LBL_PORTAL_ADD_MODULE_BUTTON', $QUALIFIED_MODULE)}</button>
											</div>
											<div class="form-text">{vtranslate('LBL_PORTAL_ADD_MODULE_MESSAGE', $QUALIFIED_MODULE)}</div>
										</div>
									{/if}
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
							</div>
						</div>
					</div>
					<div class="tab-pane fade" id="portalTabPayments" role="tabpanel" aria-labelledby="portalTabPaymentsTab">
						<div class="container-fluid px-3 mt-3 js-payment-transfer">
							<h4 class="pb-3 border-bottom">{vtranslate('LBL_PORTAL_PAYMENT_TRANSFER', $QUALIFIED_MODULE)}</h4>
							<div class="form-group row align-items-center">
								<label for="paymentTransferEnabled" class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_PAYMENT_TRANSFER_ENABLED', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<div class="d-flex align-items-center gap-2">
										<div class="form-check form-switch mb-0">
											<input class="form-check-input js-payment-enabled" type="checkbox" role="switch" id="paymentTransferEnabled"{if $PAYMENT_TRANSFER.enabled} checked{/if}>
										</div>
										<i class="fa fa-info-circle" data-bs-toggle="tooltip" title="{vtranslate('LBL_PORTAL_PAYMENT_TRANSFER_MESSAGE', $QUALIFIED_MODULE)|escape}"></i>
									</div>
								</div>
							</div>
							<div class="form-group row">
								<label class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_PAYMENT_ACCOUNTS', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-9 fieldValue pb-3">
									<table class="table table-sm align-middle mb-2">
										<thead>
											<tr>
												<th>{vtranslate('LBL_PORTAL_PAYMENT_CURRENCY', $QUALIFIED_MODULE)}</th>
												<th>IBAN</th>
												<th>SWIFT</th>
												<th>{vtranslate('LBL_PORTAL_PAYMENT_BANK', $QUALIFIED_MODULE)}</th>
												<th></th>
											</tr>
										</thead>
										<tbody class="js-payment-accounts">
											{foreach $PAYMENT_TRANSFER.accounts as $ACCOUNT}
												{include file='PaymentAccountRow.tpl'|vtemplate_path:$QUALIFIED_MODULE ACCOUNT=$ACCOUNT}
											{/foreach}
										</tbody>
									</table>
									<template class="js-payment-account-template">
										{include file='PaymentAccountRow.tpl'|vtemplate_path:$QUALIFIED_MODULE ACCOUNT=$PAYMENT_EMPTY_ACCOUNT}
									</template>
									<button type="button" class="btn btn-sm btn-outline-secondary js-payment-account-add"><i class="fa fa-plus me-2"></i>{vtranslate('LBL_PORTAL_PAYMENT_ADD_ACCOUNT', $QUALIFIED_MODULE)}</button>
									<div class="form-text">{vtranslate('LBL_PORTAL_PAYMENT_ACCOUNTS_MESSAGE', $QUALIFIED_MODULE)}</div>
								</div>
							</div>
							<div class="form-group row">
								<label class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_PAYMENT_QR_CODES', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-9 fieldValue pb-3">
									{foreach $PAYMENT_QR_FORMATS as $FORMAT_CODE => $FORMAT_NAME}
										<div class="form-check form-check-inline">
											<input class="form-check-input js-payment-format" type="checkbox" id="paymentQrFormat_{$FORMAT_CODE}" value="{$FORMAT_CODE}"{if in_array($FORMAT_CODE, $PAYMENT_TRANSFER.formats)} checked{/if}>
											<label class="form-check-label" for="paymentQrFormat_{$FORMAT_CODE}">{$FORMAT_NAME}</label>
										</div>
									{/foreach}
									<div class="form-text">{vtranslate('LBL_PORTAL_PAYMENT_QR_CODES_MESSAGE', $QUALIFIED_MODULE)}</div>
								</div>
							</div>
							<div class="form-group row">
								<label class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_PAYMENT_COUNTRIES', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<div class="portal-settings-scroll mb-2"><table class="table table-sm align-middle mb-0">
										<thead class="sticky-top bg-body">
											<tr>
												<th>{vtranslate('LBL_PORTAL_PAYMENT_COUNTRY', $QUALIFIED_MODULE)}</th>
												<th>{vtranslate('LBL_PORTAL_PAYMENT_QR_CODE', $QUALIFIED_MODULE)}</th>
												<th></th>
											</tr>
										</thead>
										<tbody class="js-payment-countries">
											{foreach $PAYMENT_TRANSFER.countries as $COUNTRY_CODE => $QR_FORMAT}
												{include file='PaymentCountryRow.tpl'|vtemplate_path:$QUALIFIED_MODULE COUNTRY_CODE=$COUNTRY_CODE QR_FORMAT=$QR_FORMAT}
											{/foreach}
										</tbody>
										<tfoot>
											<tr>
												<td>{vtranslate('LBL_PORTAL_PAYMENT_OTHER_COUNTRIES', $QUALIFIED_MODULE)}</td>
												<td>
													<select class="form-select form-select-sm js-payment-other" aria-label="{vtranslate('LBL_PORTAL_PAYMENT_OTHER_COUNTRIES', $QUALIFIED_MODULE)}">
														{foreach $PAYMENT_QR_FORMATS as $FORMAT_CODE => $FORMAT_NAME}
															<option value="{$FORMAT_CODE}"{if $PAYMENT_TRANSFER.other eq $FORMAT_CODE} selected{/if}>{$FORMAT_NAME}</option>
														{/foreach}
														<option value="none"{if $PAYMENT_TRANSFER.other eq 'none'} selected{/if}>{vtranslate('LBL_PORTAL_PAYMENT_NO_QR', $QUALIFIED_MODULE)}</option>
													</select>
												</td>
												<td></td>
											</tr>
										</tfoot>
									</table></div>
									<template class="js-payment-country-template">
										{include file='PaymentCountryRow.tpl'|vtemplate_path:$QUALIFIED_MODULE COUNTRY_CODE='' QR_FORMAT=''}
									</template>
									<button type="button" class="btn btn-sm btn-outline-secondary js-payment-country-add"><i class="fa fa-plus me-2"></i>{vtranslate('LBL_PORTAL_PAYMENT_ADD_COUNTRY', $QUALIFIED_MODULE)}</button>
									<div class="form-text">{vtranslate('LBL_PORTAL_PAYMENT_COUNTRIES_MESSAGE', $QUALIFIED_MODULE)}</div>
								</div>
							</div>
						</div>
						<div class="container-fluid px-3 mt-3 js-payment-card">
							<h4 class="pb-3 border-bottom">{vtranslate('LBL_PORTAL_CARD_PAYMENT', $QUALIFIED_MODULE)}</h4>
							<div class="form-group row align-items-center">
								<label for="paymentCardEnabled" class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_CARD_ENABLED', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<div class="d-flex align-items-center gap-2">
										<div class="form-check form-switch mb-0">
											<input class="form-check-input js-payment-card-enabled" type="checkbox" role="switch" id="paymentCardEnabled"{if $PAYMENT_CARD.enabled} checked{/if}>
										</div>
										{if $PAYMENT_CARD.secret_key_hint}
											<span class="badge {if $PAYMENT_CARD.test_mode}text-bg-warning{else}text-bg-success{/if}">{if $PAYMENT_CARD.test_mode}{vtranslate('LBL_PORTAL_CARD_TEST_MODE', $QUALIFIED_MODULE)}{else}{vtranslate('LBL_PORTAL_CARD_LIVE_MODE', $QUALIFIED_MODULE)}{/if}</span>
										{/if}
										<i class="fa fa-info-circle" data-bs-toggle="tooltip" title="{vtranslate('LBL_PORTAL_CARD_MESSAGE', $QUALIFIED_MODULE)|escape}"></i>
									</div>
								</div>
							</div>
							<div class="form-group row align-items-center">
								<label for="paymentCardSecretKey" class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_CARD_SECRET_KEY', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<input type="password" class="form-control js-payment-card-secret-key" id="paymentCardSecretKey" autocomplete="new-password" placeholder="{if $PAYMENT_CARD.secret_key_hint}{$PAYMENT_CARD.secret_key_hint|escape}{else}sk_test_…{/if}">
									<div class="form-text">{vtranslate('LBL_PORTAL_CARD_SECRET_KEY_MESSAGE', $QUALIFIED_MODULE)}</div>
								</div>
							</div>
							<div class="form-group row align-items-center">
								<label for="paymentCardWebhookSecret" class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_CARD_WEBHOOK_SECRET', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<input type="password" class="form-control js-payment-card-webhook-secret" id="paymentCardWebhookSecret" autocomplete="new-password" placeholder="{if $PAYMENT_CARD.webhook_secret_hint}{$PAYMENT_CARD.webhook_secret_hint|escape}{else}whsec_…{/if}">
									<div class="form-text">{vtranslate('LBL_PORTAL_CARD_WEBHOOK_MESSAGE', $QUALIFIED_MODULE)}</div>
									<input type="text" class="form-control form-control-sm mt-2" value="{$PAYMENT_WEBHOOK_URL|escape}" readonly aria-label="{vtranslate('LBL_PORTAL_CARD_WEBHOOK_URL', $QUALIFIED_MODULE)}">
								</div>
							</div>
							<div class="form-group row align-items-center">
								<label for="paymentCardNotify" class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_CARD_NOTIFY', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<div class="form-check form-switch mb-0">
										<input class="form-check-input js-payment-card-notify" type="checkbox" role="switch" id="paymentCardNotify"{if $PAYMENT_CARD.notify} checked{/if}>
									</div>
									<div class="form-text">{vtranslate('LBL_PORTAL_CARD_NOTIFY_MESSAGE', $QUALIFIED_MODULE)}</div>
								</div>
							</div>
							<div class="form-group row align-items-center">
								<label for="paymentCardReceipt" class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_CARD_RECEIPT', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<div class="form-check form-switch mb-0">
										<input class="form-check-input js-payment-card-receipt" type="checkbox" role="switch" id="paymentCardReceipt"{if $PAYMENT_CARD.receipt} checked{/if}>
									</div>
									<div class="form-text">{vtranslate('LBL_PORTAL_CARD_RECEIPT_MESSAGE', $QUALIFIED_MODULE)}</div>
								</div>
							</div>
							<div class="form-group row align-items-center">
								<label for="paymentCardSubscription" class="col-lg-3 control-label fieldLabel pb-3">
									<span>{vtranslate('LBL_PORTAL_CARD_SUBSCRIPTION', $QUALIFIED_MODULE)}</span>
								</label>
								<div class="col-lg-6 fieldValue pb-3">
									<div class="form-check form-switch mb-0">
										<input class="form-check-input js-payment-card-subscription" type="checkbox" role="switch" id="paymentCardSubscription"{if $PAYMENT_CARD.subscription} checked{/if}>
									</div>
									<div class="form-text">{vtranslate('LBL_PORTAL_CARD_SUBSCRIPTION_MESSAGE', $QUALIFIED_MODULE)}</div>
								</div>
							</div>
						</div>
					</div>
					<div class="tab-pane fade" id="portalTabFiles" role="tabpanel" aria-labelledby="portalTabFilesTab">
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
					</div>
				</div>
				<div class="portal-settings-actions border-top bg-body p-3 d-flex justify-content-end">
					<button type="submit" class="btn btn-primary active saveButton" id="savePortalInfo" name="savePortalInfo" disabled>{vtranslate('LBL_SAVE', $MODULE)}</button>
				</div>
			</form>
		</div>
	</div>
{/strip}
