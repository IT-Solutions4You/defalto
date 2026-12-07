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

class Users_ForgotPassword_Handler
{
    public function changePassword($data)
    {
        $request = new Vtiger_Request($data);
        $userName = $request->get('username');
        $viewer = Vtiger_Viewer::getInstance();
        $companyModel = Vtiger_CompanyDetails_Model::getInstanceById();
        $companyName = $companyModel->get('organizationname');
        $organisationDetails = $companyModel->getLogo();
        $logoTitle = $organisationDetails->get('title');
        $logoName = $organisationDetails->get('imagename');
        $moduleName = 'Users';
        $viewer->assign('LOGOURL', Core_Utils_Helper::getSiteUrl('test/logo/' . $logoName));
        $viewer->assign('TITLE', $logoTitle);
        $viewer->assign('COMPANYNAME', $companyName);
        $viewer->assign('USERNAME', $userName);
        $changePasswordTrackUrl = Core_Utils_Helper::getSiteUrl('modules/Users/actions/ForgotPassword.php');

        $expiryTime = (int)$request->get('time') + (60 * 60);
        $currentTime = time();
        if ($expiryTime > $currentTime) {
            $secretToken = uniqid();
            $secretHash = hash('sha256', $userName . $secretToken);
            $options = [
                'handler_path'     => 'modules/Users/handlers/ForgotPassword.php',
                'handler_class'    => 'Users_ForgotPassword_Handler',
                'handler_function' => 'changePassword',
                'onetime'          => 1,
                'handler_data'     => [
                    'username'     => $userName,
                    'secret_token' => $secretToken,
                    'secret_hash'  => $secretHash
                ]
            ];
            $trackURL = Vtiger_ShortURL_Helper::generateURL($options);
            $shortURLID = explode('id=', $trackURL);
            $viewer->assign('SHORTURL_ID', $shortURLID[1]);
            $viewer->assign('SECRET_HASH', $secretHash);
        } else {
            $viewer->assign('LINK_EXPIRED', true);
        }

        $viewer->assign('TRACKURL', $changePasswordTrackUrl);
        $viewer->assign('MODULE', $moduleName);
        $viewer->view('ForgotPassword.tpl', $moduleName);
    }
}