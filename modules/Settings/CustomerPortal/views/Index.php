<?php
/*************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *************************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Settings_CustomerPortal_Index_View extends Settings_Vtiger_Index_View
{
    public function process(Vtiger_Request $request)
    {
        $moduleName = $request->getModule();
        $qualifiedModuleName = $request->getModule(false);
        $viewer = $this->getViewer($request);

        $moduleModel = Settings_Vtiger_Module_Model::getInstance($qualifiedModuleName);
        $moduleModelList = $moduleModel->getModulesList();
        $contactRelatedmoduleModelList = $moduleModel->getContactRelatedModulesList();
        $moduleSequence = $moduleModel->max_sequence + 1;

        $disableModules = ['Contacts', 'Accounts'];
        $widgetsModules = ['HelpDesk', 'Faq', 'Documents'];
        foreach ($moduleModelList as $key => $retrievedModuleModel) {
            $moduleName = $retrievedModuleModel->getName();
            if (in_array($moduleName, $disableModules)) {
                unset($moduleModelList[$key]);
            }

            if (in_array($moduleName, $widgetsModules)) {
                $widgetsModuleList[getTabname($key)] = 1;
            }
        }
        $moduleModel->getDashboardInfo();
        $dashboardInfo = $moduleModel->get('dashboardInfo');
        $viewer->assign('PORTAL_URL', vglobal('PORTAL_URL'));
        $viewer->assign('QUALIFIED_MODULE', $qualifiedModuleName);
        $viewer->assign('MODULES_MODELS', $moduleModelList);
        $viewer->assign('USER_MODELS', Users_Record_Model::getAll(true));
        $viewer->assign('GROUP_MODELS', Settings_Groups_Record_Model::getAll());
        $portalUserId = Settings_CustomerPortal_PortalUser_Model::getValidUserId();
        $privateSharingModules = Settings_CustomerPortal_PortalUser_Model::getPrivateSharingModules();
        $loginCollisions = $moduleModel->getLoginCollisions();
        $viewer->assign('CURRENT_PORTAL_USER', $portalUserId);
        $viewer->assign('PORTAL_USER_CANDIDATES', Settings_CustomerPortal_PortalUser_Model::getCandidates());
        $viewer->assign('PORTAL_PRIVATE_SHARING_MODULES', $privateSharingModules);
        $viewer->assign('PORTAL_LOGIN_COLLISIONS', $loginCollisions);
        // The General tab is marked while one of its warnings is shown.
        $viewer->assign('PORTAL_SETTINGS_WARNING', !$portalUserId || $privateSharingModules || $loginCollisions);
        $viewer->assign('PORTAL_SHOW_HISTORY', $moduleModel->isHistoryEnabled());
        $viewer->assign('CURRENT_DEFAULT_ASSIGNEE', $moduleModel->getCurrentDefaultAssignee());
        $default_shortcuts = $dashboardInfo['shortcuts'];
        $announcement = $dashboardInfo['announcement'];
        $widgets = json_decode($dashboardInfo['widgets'], true);
        $supportNotification = $dashboardInfo['support_notification'];
        $viewer->assign('DEFAULT_SHORTCUTS', $default_shortcuts);
        $viewer->assign('ANNOUNCEMENT', $announcement);
        $viewer->assign('WIDGETS', $widgets);
        $viewer->assign('SUPPORTNOTIFICATION', $supportNotification);
        $viewer->assign('WIDGETS_MODULE_LIST', $widgetsModuleList);
        $uploadLimits = $moduleModel->getUploadLimits();
        $viewer->assign('UPLOAD_LIMITS', $uploadLimits);
        $viewer->assign('UPLOAD_EXTENSIONS', implode(', ', $uploadLimits['extensions']));
        $viewer->assign('CRM_UPLOAD_MAX_SIZE', $moduleModel->getCrmUploadMaxSize());
        $viewer->assign('UPLOAD_MAX_FILES_LIMIT', Settings_CustomerPortal_Module_Model::UPLOAD_MAX_FILES_LIMIT);
        $countries = array_column(Core_Country_Model::getInstance()->getCountries(), 'name', 'code');
        ksort($countries);
        $viewer->assign('PAYMENT_TRANSFER', $moduleModel->getPaymentTransferSettings())
            ->assign('PAYMENT_EMPTY_ACCOUNT', ['currency' => '', 'iban' => '', 'swift' => '', 'bank' => ''])
            ->assign('PAYMENT_QR_FORMATS', Core_PaymentQr_Helper::FORMATS)
            ->assign('PAYMENT_CURRENCIES', array_column(getAllCurrencies() ?: [], 'currencycode'))
            ->assign('PAYMENT_COUNTRIES', $countries)
            ->assign('PORTAL_AVAILABLE_MODULES', $moduleModel->getAvailablePortalModules())
            ->assign('PAYMENT_CARD', $moduleModel->getPaymentCardSettings())
            ->assign('PAYMENT_WEBHOOK_URL', rtrim((string)vglobal('site_URL'), '/') . '/modules/Api/webhook.php?gateway=stripe');

        Core_Modifiers_Model::modifyForClass(get_class($this), 'process', $request->getModule(), $viewer, $request);

        $viewer->view('Index.tpl', $qualifiedModuleName);
    }

    /**
     * Adds the styles of the settings page (tabs, sticky save bar, scrolling country list).
     *
     * @param Vtiger_Request $request Current request
     * @return array CSS instances
     */
    public function getHeaderCss(Vtiger_Request $request): array
    {
        return array_merge(
            parent::getHeaderCss($request),
            $this->checkAndConvertCssStyles(['~layouts/' . Vtiger_Viewer::getDefaultLayoutName() . '/modules/Settings/CustomerPortal/resources/CustomerPortal.css'])
        );
    }

    /**
     * @inheritDoc
     */
    public function getHeaderScripts(Vtiger_Request $request): array
    {
        $headerScriptInstances = parent::getHeaderScripts($request);
        $moduleName = $request->getModule();

        $jsFileNames = [
            "modules.Settings.$moduleName.resources.CustomerPortal"
        ];

        $jsScriptInstances = $this->checkAndConvertJsScripts($jsFileNames);

        return array_merge($headerScriptInstances, $jsScriptInstances);
    }
}