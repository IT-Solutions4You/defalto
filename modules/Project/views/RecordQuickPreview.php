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
    public function getQuickPreviewHeaderCss(Vtiger_Request $request): array
    {
        return $this->checkAndConvertCssStyles([
            '~/layouts/d1/modules/Project/resources/Summary.css',
        ]);
    }
}
