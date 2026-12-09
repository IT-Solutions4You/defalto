<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Installer_Libraries_View extends Installer_Index_View
{
    public function process(Vtiger_Request $request)
    {
        $moduleName = $request->getModule();
        $libraries = Installer_Composer_Model::getLibraryDirectories(
            rtrim(Core_Utils_Helper::getRootDirectory(), '/\\')
        );
        $viewer = $this->getViewer($request);
        $viewer->assign('LIBRARIES', $libraries);
        $viewer->assign('TEMPLATE', 'Libraries.tpl');
        $viewer->view('Index.tpl', $moduleName);
    }
}
