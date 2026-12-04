<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Core_StyleGuide_View extends Vtiger_Footer_View
{
    /**
     * @inheritDoc
     */
    public function getPageTitle(Vtiger_Request $request): string
    {
        return 'Defalto Style Guide';
    }

    /**
     * @inheritDoc
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();

        if (!$currentUser || !$currentUser->isAdminUser()) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED', 'Vtiger'));
        }

        return true;
    }

    public function getHeaderScripts(Vtiger_Request $request): array
    {
        return array_merge(parent::getHeaderScripts($request), $this->checkAndConvertJsScripts([
            'modules.Core.resources.ColorPalette',
        ]));
    }

    public function getHeaderCss(Vtiger_Request $request): array
    {
        return array_merge(parent::getHeaderCss($request), $this->checkAndConvertCssStyles([
            '~layouts/' . Vtiger_Viewer::getDefaultLayoutName() . '/modules/Core/resources/ColorPalette.css',
        ]));
    }

    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request): void
    {
        $viewer = $this->getViewer($request);
        $variants = [
            ['color' => 'primary', 'label' => 'LBL_SAVE'],
            ['color' => 'secondary', 'label' => 'LBL_CANCEL'],
            ['color' => 'success', 'label' => 'LBL_COMPLETED'],
            ['color' => 'danger', 'label' => 'LBL_DELETE'],
            ['color' => 'warning', 'label' => 'LBL_WARNING'],
            ['color' => 'info', 'label' => 'LBL_DETAILS'],
            ['color' => 'light', 'label' => 'LBL_SUMMARY'],
            ['color' => 'dark', 'label' => 'LBL_HISTORY'],
        ];
        $states = [
            ['label' => ':default', 'class' => '', 'disabled' => false, 'loading' => false],
            ['label' => ':hover', 'class' => 'core-style-hover', 'disabled' => false, 'loading' => false],
            ['label' => ':focus', 'class' => 'core-style-focus', 'disabled' => false, 'loading' => false],
            ['label' => ':active', 'class' => 'active', 'disabled' => false, 'loading' => false],
            ['label' => ':disabled', 'class' => '', 'disabled' => true, 'loading' => false],
            ['label' => 'loading', 'class' => '', 'disabled' => true, 'loading' => true],
        ];

        foreach ($variants as $index => $variant) {
            $variants[$index]['message'] = 'LBL_EXAMPLE_' . strtoupper($variant['color']);
            $variants[$index]['record'] = ['Northwind Studio', 'Atlas Design', 'Bluebird Labs', 'Cedar Works', 'Maple House', 'Oak Partners', 'River Studio', 'Summit Group'][$index];
            $variants[$index]['icon'] = ['fa-pen', 'fa-clock', 'fa-check', 'fa-xmark', 'fa-triangle-exclamation', 'fa-circle-info', 'fa-users', 'fa-box-archive'][$index];
            $variants[$index]['progress'] = [25, 0, 100, 35, 60, 75, 90, 100][$index];
        }

        $viewer->assign('COLOR_GROUPS', Core_ColorPalette_Model::getGroups());
        $viewer->assign('STYLE_VARIANTS', $variants);
        $viewer->assign('STYLE_STATES', $states);
        $viewer->view('StyleGuide.tpl', 'Core');
    }
}
