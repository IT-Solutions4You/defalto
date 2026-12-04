<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Project_RecordQuickPreview_View extends Vtiger_RecordQuickPreview_View
{
    public function getQuickPreviewHeaderScripts(Vtiger_Request $request): array
    {
        return array_merge(parent::getQuickPreviewHeaderScripts($request), $this->checkAndConvertJsScripts([
            '~/vendor/fullcalendar/fullcalendar/lib/main.js',
            'modules.Project.resources.Schedule',
        ]));
    }

    public function getQuickPreviewHeaderCss(Vtiger_Request $request): array
    {
        return $this->checkAndConvertCssStyles([
            '~/layouts/d1/modules/Project/resources/Summary.css',
            '~/vendor/fullcalendar/fullcalendar/lib/main.css',
            '~/layouts/d1/modules/Project/resources/Schedule.css',
        ]);
    }
}
