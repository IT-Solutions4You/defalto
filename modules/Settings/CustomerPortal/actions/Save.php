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

class Settings_CustomerPortal_Save_Action extends Settings_Vtiger_Index_Action
{
    public function process(Vtiger_Request $request)
    {
        $qualifiedModuleName = $request->getModule(false);
        $enableModules = $request->get('enableModules');
        $defaultAssignee = $request->get('defaultAssignee');
        $response = new Vtiger_Response();
        if ($defaultAssignee && $enableModules) {
            $moduleModel = Settings_CustomerPortal_Module_Model::getInstance($qualifiedModuleName);
            $moduleModel->set('enableModules', $enableModules);
            $moduleModel->set('defaultAssignee', $defaultAssignee);
            $moduleModel->set('moduleSequence', $request->get('portalModulesInfo'));
            $moduleModel->set('support_notification', $request->get('renewalPeriod'));
            $moduleModel->set('announcement', $request->get('announcement'));
            $moduleModel->set('shortcuts', $request->get('defaultShortcuts'));
            $moduleModel->set('moduleFieldsInfo', $request->get('moduleFieldsInfo'));
            $moduleModel->set('relatedModuleList', $request->get('relatedModuleList'));
            $moduleModel->set('widgets', $request->get('activeWidgets'));
            $moduleModel->set('recordsVisible', $request->get('recordsVisible'));
            $moduleModel->set('hiddenStatuses', $request->get('hiddenStatuses'));
            $moduleModel->set('recordPermissions', $request->get('recordPermissions'));

            if ($request->has('portalUser')) {
                $portalUserId = (int)$request->get('portalUser');

                if ($portalUserId > 0) {
                    Settings_CustomerPortal_PortalUser_Model::savePortalUser($portalUserId);
                } else {
                    Settings_CustomerPortal_PortalUser_Model::clearPortalUser();
                }
            }

            if ($request->has('uploadMaxSize')) {
                // The whole settings form was sent; an unchecked switch is not part of it.
                $moduleModel->set('showHistory', in_array((string)$request->get('showHistory'), ['1', 'on', 'true'], true));
                $moduleModel->set('uploadMaxSize', $request->get('uploadMaxSize'));
                $moduleModel->set('uploadMaxFiles', $request->get('uploadMaxFiles'));
                $moduleModel->set('uploadExtensions', $request->get('uploadExtensions'));
                $paymentTransfer = $request->get('paymentTransfer');

                if (is_array($paymentTransfer)) {
                    $moduleModel->set('paymentTransfer', $paymentTransfer);
                }

                // Keys are read raw: purification would alter characters of a secret.
                $paymentCard = json_decode((string)$request->getRaw('paymentCard'), true);

                if (is_array($paymentCard)) {
                    $moduleModel->set('paymentCard', $paymentCard);
                }
            }

            $moduleModel->save();
            $response->setResult(['success' => true]);
        } else {
            $response->setResult(['success' => false]);
        }
        $response->emit();
    }

    /**
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }
}
