<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 * Copyright (c) IT-Solutions4You s.r.o.
 * Licensed under the GNU AGPL v3 License. See LICENSE-AGPLv3.txt.
 */

class Core_ColorPalette_View extends Core_StyleGuide_View
{
    public function preProcess(Vtiger_Request $request, bool $display = true): void
    {
    }

    public function postProcess(Vtiger_Request $request): void
    {
    }

    public function process(Vtiger_Request $request): void
    {
        // Existing bookmarks open the same combined workspace.
        header('Location: index.php?module=Core&view=StyleGuide#colors');
    }
}
